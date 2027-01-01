<?php
/** @license GNU General Public License version 2 or later */
namespace JoomlaTR\Component\JtForum\Administrator\Model;

use Joomla\CMS\MVC\Model\ListModel;
use Joomla\Database\ParameterType;

defined('_JEXEC') or die;

abstract class ActivityModel extends ListModel
{
    use ModerationScopeTrait;

    protected $filter_fields = ['search', 'state', 'category', 'a.created', 't.title', 'c.title', 'u.name'];

    protected function populateState($ordering = null, $direction = null)
    {
        parent::populateState('a.created', 'DESC');
        foreach (['search', 'state', 'category'] as $name) {
            $value = $this->state->get('filter.' . $name);
            $this->setState('filter.' . $name, is_scalar($value) ? trim((string) $value) : '');
        }
        $limit = (int) $this->state->get('list.limit');
        if ($limit < 1 || $limit > 100) {
            $this->setState('list.limit', 20);
        }
    }

    protected function getStoreId($id = '')
    {
        return parent::getStoreId($id . serialize($this->getState()->get('filter')));
    }

    public function getFilterForm($data = [], $loadData = true)
    {
        $form = parent::getFilterForm($data, $loadData);
        $field = $form->getField('category', 'filter');
        foreach ($this->categories() as $id => $title) {
            $field->addOption($title, ['value' => (string) $id]);
        }
        return $form;
    }

    protected function getListQuery()
    {
        $db = $this->getDatabase();
        $kind = static::KIND;
        $query = $db->createQuery()
            ->from($db->quoteName('#__jtforum_topics', 't'))
            ->join('INNER', '#__categories c ON c.id = t.catid')
            ->select('t.id AS topic_id, t.title, c.title AS category_title, u.name AS actor');
        if ($kind === 'topics') {
            $alias = 't';
            $query->select('t.locked, t.pinned, t.view_count, t.accepted_post_id')
                ->select('(SELECT COUNT(*) FROM #__jtforum_posts p WHERE p.topic_id = t.id) AS replies');
        } else {
            $alias = 'a';
            if ($kind === 'replies') {
                $query->join('INNER', '#__jtforum_posts a ON a.topic_id = t.id')
                    ->select('a.id AS post_id, a.body');
            } else {
                $query->join('INNER', '#__jtforum_reports a ON a.topic_id = t.id')
                    ->select('a.post_id, a.reason');
            }
            $query->select('(SELECT COUNT(*) FROM #__jtforum_posts p WHERE p.topic_id = t.id AND p.id < '
                . ($kind === 'replies' ? 'a.id' : 'a.post_id') . ') AS preceding_count');
        }
        $query->join('LEFT', '#__users u ON u.id = ' . $alias . '.user_id')
            ->select($alias . '.created, ' . $alias . '.state');
        $allowed = array_keys($this->categories());
        if (!$allowed) {
            return $query->where('1 = 0');
        }
        $query->whereIn('t.catid', $allowed, ParameterType::INTEGER);
        $category = (int) $this->getState('filter.category');
        if ($category > 0) {
            $query->where('t.catid = :category')->bind(':category', $category, ParameterType::INTEGER);
        }
        $state = $this->getState('filter.state');
        if (in_array($state, ['0', '1'], true)) {
            $status = (int) $state;
            $query->where($alias . '.state = :status')->bind(':status', $status, ParameterType::INTEGER);
        }
        $search = mb_substr($this->getState('filter.search'), 0, 180);
        if ($search !== '') {
            $term = '%' . $search . '%';
            $conditions = ['LOWER(t.title) LIKE LOWER(:title)', 'LOWER(u.name) LIKE LOWER(:actor)'];
            $query->bind(':title', $term)->bind(':actor', $term);
            if ($kind !== 'topics') {
                $conditions[] = 'LOWER(' . ($kind === 'replies' ? 'a.body' : 'a.reason') . ') LIKE LOWER(:term)';
                $query->bind(':term', $term);
            }
            $query->where('(' . implode(' OR ', $conditions) . ')');
        }
        $column = $this->getState('list.ordering');
        if (!in_array($column, ['t.title', 'c.title', 'u.name'], true)) {
            $column = $alias . '.created';
        }
        $direction = strtoupper((string) $this->getState('list.direction')) === 'ASC' ? 'ASC' : 'DESC';
        $query->order($column . ' ' . $direction)->order('t.id DESC');
        if ($kind === 'reports') {
            $query->order('a.post_id DESC, a.user_id DESC');
        } elseif ($kind === 'replies') {
            $query->order('a.id DESC');
        }
        return $query;
    }
}
