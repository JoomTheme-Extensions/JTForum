<?php

/**
 * @package     JTForum
 * @copyright   (C) 2026 Joomla! Türkiye
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Installer\InstallerAdapter;
use Joomla\CMS\Installer\InstallerScriptInterface;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Log\Log;
use Joomla\CMS\Schema\ChangeSet;
use Joomla\Database\ParameterType;
use Joomla\Database\DatabaseAwareInterface;
use Joomla\Database\DatabaseAwareTrait;
use JoomlaTR\Component\JtForum\Administrator\Helper\Discovery;
use JoomlaTR\Component\JtForum\Administrator\Helper\TopicAlias;

\defined('_JEXEC') or die;

return new class implements InstallerScriptInterface, DatabaseAwareInterface {
    use DatabaseAwareTrait;

    public function preflight(string $type, InstallerAdapter $adapter): bool
    {
        if ($type === 'uninstall') {
            $mode = ComponentHelper::getParams('com_jtforum')->get('removal_mode', 'block');
            if (!in_array($mode, ['keep', 'purge'], true)) {
                Log::add(Text::_('COM_JTFORUM_PROTECTED'), Log::WARNING, 'jerror');

                return false;
            }

            try {
                if ($mode === 'keep') {
                    Discovery::removeSearchLinks($this->getDatabase());
                    $this->retainForum();
                } else {
                    $db = $this->getDatabase();
                    Discovery::invalidate($db);
                    // Never register destructive SQL as a rollback for a failed reinstall.
                    $sql = $adapter->getManifest()->purge->sql;
                    if (!$sql || !$adapter->getParent()->parseSQLFiles($sql)) {
                        throw new \RuntimeException('JT Forum purge failed');
                    }
                }
            } catch (\Throwable $e) {
                Log::add(Text::_('COM_JTFORUM_REMOVAL_FAILED'), Log::WARNING, 'jerror');

                return false;
            }

            return true;
        }

        if (version_compare(PHP_VERSION, '8.3.0', '<')) {
            Log::add(Text::sprintf('JLIB_INSTALLER_MINIMUM_PHP', '8.3.0'), Log::WARNING, 'jerror');

            return false;
        }

        if (version_compare(JVERSION, '6.2.2', '<')) {
            Log::add(Text::sprintf('JLIB_INSTALLER_MINIMUM_JOOMLA', '6.2.2'), Log::WARNING, 'jerror');

            return false;
        }

        try {
            $this->reconcileMaintenanceSchema($adapter);
        } catch (\Throwable $error) {
            Log::add(Text::_('COM_JTFORUM_INSTALL_SCHEMA_REVIEW'), Log::ERROR, 'jerror');

            return false;
        }

        return true;
    }

    /**
     * Joomla 6.2.2 maintenance sorts filenames lexically, whereas the installer
     * sorts version IDs semantically. The RC's 0.8.0.sql may therefore have
     * reset an already installed 0.8.0.3 schema to 0.8.0.
     * Never skip the genuine migration if the view column is absent.
     */
    private function reconcileMaintenanceSchema(InstallerAdapter $adapter): void
    {
        $db = $this->getDatabase();
        $query = $db->createQuery()->select('s.extension_id, s.version_id')
            ->from($db->quoteName('#__schemas', 's'))
            ->join('INNER', $db->quoteName('#__extensions', 'e') . ' ON e.extension_id = s.extension_id')
            ->where("e.type = 'component' AND e.element = 'com_jtforum'");
        $record = $db->setQuery($query)->loadObject();

        if (!$record || !in_array($record->version_id, ['0.8.0', '0.8.0.1', '0.8.0.2'], true)) {
            return;
        }

        $table = $db->getPrefix() . 'jtforum_topics';
        $columns = $db->getTableColumns($table);
        if (!array_key_exists('view_count', $columns)) {
            return;
        }

        // The existing column must have the expected definition, not merely its name.
        $driver = $db->getServerType();
        $folder = $driver === 'mariadb' ? 'mysql' : $driver;
        $schema = match ($driver) {
            'mysql', 'mariadb' => 'DATABASE()',
            'postgresql' => 'current_schema()',
            default => throw new \RuntimeException('Unsupported database engine'),
        };
        $query = $db->createQuery()->select('data_type, is_nullable, column_default')
            ->from($db->quoteName('information_schema.columns'))
            ->where('table_schema = ' . $schema)
            ->where('table_name = :table')->bind(':table', $table)
            ->where("column_name = 'view_count'");
        $column = $db->setQuery($query)->loadAssoc();
        // MySQL returns INFORMATION_SCHEMA field labels in uppercase.
        $column = $column ? array_change_key_case($column, CASE_LOWER) : [];
        if (strtolower((string) ($column['data_type'] ?? '')) !== 'bigint'
            || ($column['is_nullable'] ?? '') !== 'NO'
            || !in_array((string) ($column['column_default'] ?? ''), ['0', '0::bigint', "'0'::bigint"], true)) {
            throw new \RuntimeException('Unexpected existing view_count definition');
        }

        // Only reconcile a schema whose preceding integration changes are present.
        foreach (['audit', 'queue', 'cleanup', 'limits'] as $name) {
            if (!in_array($db->getPrefix() . 'jtforum_' . $name, $db->getTableList(), true)) {
                throw new \RuntimeException('Incomplete integration schema');
            }
        }
        // Check against the incoming package, not the older RC's installed SQL files.
        $updates = $adapter->getParent()->getPath('source') . '/admin/sql/updates';

        if (!is_file($updates . '/' . $folder . '/1.5.0pl1.sql')) {
            throw new \RuntimeException('Incoming migration files missing');
        }
        $changes = new ChangeSet($db, $updates);

        if ($changes->getSchema() !== '1.5.0pl1') {
            throw new \RuntimeException('Incoming schema marker missing');
        }
        // The pending forum schema is installed after this legacy marker repair.

        foreach ($changes->check() as $change) {

            if (!in_array(basename($change->file), ['1.1.0.sql', '1.1.2pl1.sql', '1.4.0.sql', '1.4.0.1.sql', '1.4.0pl2.sql', '1.4.0pl3.sql', '1.4.0pl4.sql', '1.5.0.sql', '1.5.0pl1.sql'], true)) {
                throw new \RuntimeException('Existing schema requires review');
            }
        }
        foreach ([
            "SELECT COUNT(*) FROM #__jtforum_limits WHERE user_id = 0",
            "SELECT COUNT(*) FROM #__mail_templates WHERE template_id = 'com_jtforum.notification' AND language = ''",
            "SELECT COUNT(*) FROM #__content_types WHERE type_alias = 'com_jtforum.forum'",
        ] as $sql) {
            if ((int) $db->setQuery($sql)->loadResult() !== 1) {
                throw new \RuntimeException('Missing or ambiguous integration record');
            }
        }

        $id = (int) $record->extension_id;
        $previous = (string) $record->version_id;
        $query = $db->createQuery()->update($db->quoteName('#__schemas'))
            ->set("version_id = '0.8.0.3'")
            ->where('extension_id = :id')->bind(':id', $id, ParameterType::INTEGER)
            ->where('version_id = :previous')->bind(':previous', $previous);
        $db->setQuery($query)->execute();
        if ($db->getAffectedRows() !== 1) {
            throw new \RuntimeException('Schema record changed during installation');
        }
    }

    // Joomla deletes this component's category rows and the entire ACL subtree.
    // Park their ownership, leaving IDs, nested sets and foreign keys untouched.
    private function retainForum(): void
    {
        $db = $this->getDatabase();
        $params = $db->setQuery("SELECT params FROM #__extensions WHERE type='component' AND element='com_jtforum'")->loadResult();
        $config = json_decode($params ?: '{}', false, 512, JSON_THROW_ON_ERROR);
        if (!is_object($config)) {
            throw new \RuntimeException('Invalid component settings');
        }
        unset($config->allow_uninstall);
        $config->removal_mode = 'block';
        $json = json_encode($config, JSON_THROW_ON_ERROR);
        $db->setQuery('CREATE TABLE IF NOT EXISTS #__jtforum_retained (id INTEGER PRIMARY KEY, settings TEXT NOT NULL)')->execute();
        $db->transactionStart();
        try {
            $query = $db->createQuery()->insert($db->quoteName('#__jtforum_retained'))
                ->columns(['id', 'settings'])->values('1, :settings')->bind(':settings', $json);
            $db->setQuery($query)->execute();
            $this->moveOwnership('com_jtforum', 'com_jtforum_retained');
            $db->transactionCommit();
        } catch (\Throwable $e) {
            $db->transactionRollback();
            throw $e;
        }
    }

    private function moveOwnership(string $from, string $to): void
    {
        $db = $this->getDatabase();
        $old = $db->quote($from);
        $new = $db->quote($to);
        if ($db->setQuery("SELECT COUNT(*) FROM #__categories WHERE extension = " . $new)->loadResult()
            || $db->setQuery("SELECT COUNT(*) FROM #__assets WHERE name = " . $new)->loadResult()) {
            throw new \RuntimeException('Conflicting JT Forum records');
        }
        $db->setQuery("UPDATE #__assets SET name = " . $new . " WHERE name = " . $old)->execute();
        if ((int) $db->getAffectedRows() !== 1) {
            throw new \RuntimeException('Missing JT Forum ACL root');
        }
        $db->setQuery("UPDATE #__categories SET extension = " . $new . " WHERE extension = " . $old)->execute();
    }

    public function install(InstallerAdapter $adapter): bool
    {
        $db = $this->getDatabase();
        if (!in_array($db->getPrefix() . 'jtforum_retained', $db->getTableList(), true)) {
            return true;
        }

        $db->transactionStart();
        try {
            $settings = $db->setQuery('SELECT settings FROM #__jtforum_retained WHERE id=1')->loadResult();
            if ($settings !== null) {
                $config = json_decode($settings, false, 512, JSON_THROW_ON_ERROR);
                $config->removal_mode = 'block';
                $json = json_encode($config, JSON_THROW_ON_ERROR);
                $this->moveOwnership('com_jtforum_retained', 'com_jtforum');
                $query = $db->createQuery()->update($db->quoteName('#__extensions'))
                    ->set('params = :settings')->where("type='component' AND element='com_jtforum'")
                    ->bind(':settings', $json);
                $db->setQuery($query)->execute();
                $db->setQuery('DELETE FROM #__jtforum_retained WHERE id=1')->execute();
            }
            $db->transactionCommit();
        } catch (\Throwable $e) {
            $db->transactionRollback();
            throw new \RuntimeException(Text::_('COM_JTFORUM_RESTORE_FAILED'), 0, $e);
        }

        return true;
    }

    public function update(InstallerAdapter $adapter): bool
    {
        return true;
    }

    public function uninstall(InstallerAdapter $adapter): bool
    {
        return true;
    }

    // MySQL lacks portable ADD COLUMN/INDEX IF NOT EXISTS. Check each
    // legacy addition independently so an interrupted update can resume.
    private function ensureMysqlSchema(): void
    {
        $db = $this->getDatabase();
        if (!in_array($db->getServerType(), ['mysql', 'mariadb'], true)) {
            return;
        }
        $prefix = $db->getPrefix() . 'jtforum_';
        $columns = [];
        foreach ([
            ['topics', 'pinned', "tinyint NOT NULL DEFAULT 0"],
            ['topics', 'accepted_post_id', "int unsigned NOT NULL DEFAULT 0"],
            ['topics', 'body_format', "tinyint NOT NULL DEFAULT 0"],
            ['posts', 'body_format', "tinyint NOT NULL DEFAULT 0"],
            ['subscriptions', 'notify', "tinyint NOT NULL DEFAULT 0"],
            ['attachments', 'storage_key', "varchar(64) NOT NULL DEFAULT ''"],
            ['topics', 'view_count', "bigint NOT NULL DEFAULT 0"],
            ['topics', 'support_details', "text NULL"],
            ['topics', 'alias', "varchar(191) NULL"],
        ] as [$table, $field, $definition]) {
            $name = $prefix . $table;
            $columns[$name] ??= $db->getTableColumns($name);
            if (!isset($columns[$name][$field])) {
                $db->setQuery('ALTER TABLE ' . $db->quoteName($name) . ' ADD COLUMN '
                    . $db->quoteName($field) . ' ' . $definition)->execute();
            }
        }
        $topics = $prefix . 'topics';
        $where = ' WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ' . $db->quote($topics)
            . " AND COLUMN_NAME = 'catid'";
        $fk = $db->setQuery('SELECT REFERENCED_TABLE_NAME FROM information_schema.KEY_COLUMN_USAGE'
            . $where . " AND REFERENCED_COLUMN_NAME = 'id'")->loadResult();
        if (!$fk) {
            $db->setQuery('ALTER TABLE #__jtforum_topics MODIFY catid int NOT NULL, '
                . 'ADD FOREIGN KEY (catid) REFERENCES #__categories (id) ON DELETE RESTRICT')->execute();
        } elseif ($fk !== $db->getPrefix() . 'categories') {
            throw new \RuntimeException('Unexpected JT Forum category reference');
        }
        foreach ([
            ['queue', 'idx_jtforum_due', 'INDEX', '(next_try, id)'],
            ['subscriptions', 'idx_jtforum_notify', 'INDEX', '(target_type, target_id, notify, user_id)'],
            ['topics', '#__jtforum_topic_alias', 'UNIQUE INDEX', '(catid, alias)'],
            ['topics', 'idx_jtf_topics_author', 'INDEX', '(user_id, state, created, id)'],
            ['posts', 'idx_jtf_posts_author', 'INDEX', '(user_id, state, created, id)'],
        ] as [$table, $index, $kind, $fields]) {
            $name = $prefix . $table;
            $index = str_replace('#__', $db->getPrefix(), $index);
            $found = $db->setQuery('SELECT COLUMN_NAME, NON_UNIQUE FROM information_schema.STATISTICS'
                . ' WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ' . $db->quote($name)
                . ' AND INDEX_NAME = ' . $db->quote($index) . ' ORDER BY SEQ_IN_INDEX')->loadRowList();
            if (!$found) {
                $db->setQuery('CREATE ' . $kind . ' ' . $db->quoteName($index)
                    . ' ON ' . $db->quoteName($name) . ' ' . $fields)->execute();
            } elseif (array_column($found, 0) !== array_map('trim', explode(',', trim($fields, '()')))
                || ($kind === 'UNIQUE INDEX' && (int) $found[0][1] !== 0)) {
                throw new \RuntimeException('Unexpected JT Forum index definition: ' . $index);
            }
        }
    }

    // Keep conditional DDL outside Joomla's positional SQL maintenance parser.
    private function ensurePostgresSchema(): void
    {
        $db = $this->getDatabase();
        if ($db->getServerType() !== 'postgresql') {
            return;
        }
        foreach ([
            'CREATE INDEX IF NOT EXISTS "#__jtforum_topics_cat_state_id" ON "#__jtforum_topics" ("catid", "state", "id")',
            'CREATE INDEX IF NOT EXISTS "#__jtforum_posts_topic_state_id" ON "#__jtforum_posts" ("topic_id", "state", "id")',
            'ALTER TABLE "#__jtforum_topics" ADD COLUMN IF NOT EXISTS "pinned" smallint NOT NULL DEFAULT 0',
            'ALTER TABLE "#__jtforum_topics" ADD COLUMN IF NOT EXISTS "accepted_post_id" integer NOT NULL DEFAULT 0',
            'CREATE INDEX IF NOT EXISTS "#__jtforum_likes_user_id" ON "#__jtforum_likes" ("user_id")',
            'ALTER TABLE "#__jtforum_topics" ADD COLUMN IF NOT EXISTS "body_format" smallint NOT NULL DEFAULT 0',
            'ALTER TABLE "#__jtforum_posts" ADD COLUMN IF NOT EXISTS "body_format" smallint NOT NULL DEFAULT 0',
            'CREATE INDEX IF NOT EXISTS "#__jtforum_topic_tags_tag_id" ON "#__jtforum_topic_tags" ("tag_id")',
            'ALTER TABLE "#__jtforum_subscriptions" ADD COLUMN IF NOT EXISTS "notify" smallint NOT NULL DEFAULT 0',
            'CREATE INDEX IF NOT EXISTS "#__jtforum_attachments_message" ON "#__jtforum_attachments" ("topic_id", "post_id")',
            'ALTER TABLE "#__jtforum_attachments" ADD COLUMN IF NOT EXISTS "storage_key" varchar(64) NOT NULL DEFAULT \'\'',
            'ALTER TABLE #__jtforum_topics ADD COLUMN IF NOT EXISTS view_count bigint NOT NULL DEFAULT 0',
            'CREATE INDEX IF NOT EXISTS "#__jtforum_due" ON #__jtforum_queue (next_try, id)',
            'CREATE INDEX IF NOT EXISTS "#__jtforum_notify" ON "#__jtforum_subscriptions" ("target_type", "target_id", "notify", "user_id")',
            'ALTER TABLE "#__jtforum_topics" ADD COLUMN IF NOT EXISTS "support_details" text NULL',
            'ALTER TABLE "#__jtforum_topics" ADD COLUMN IF NOT EXISTS "alias" varchar(191) NULL',
            'CREATE UNIQUE INDEX IF NOT EXISTS "#__jtforum_topic_alias" ON "#__jtforum_topics" ("catid", "alias")',
            'CREATE INDEX IF NOT EXISTS "#__jtforum_topics_author" ON "#__jtforum_topics" ("user_id", "state", "created", "id")',
            'CREATE INDEX IF NOT EXISTS "#__jtforum_posts_author" ON "#__jtforum_posts" ("user_id", "state", "created", "id")',
            'CREATE INDEX IF NOT EXISTS "#__jtforum_inbox" ON "#__jtforum_messages" (peer,opened,id)',
            'CREATE INDEX IF NOT EXISTS "#__jtforum_outbox" ON "#__jtforum_messages" (user_id,sent_at)',
            'CREATE INDEX IF NOT EXISTS "#__jtforum_alerts" ON "#__jtforum_signals" (user_id,sent_at)',
        ] as $sql) {
            $db->setQuery($sql)->execute();
        }
        $fk = "SELECT 1 FROM pg_constraint c JOIN pg_attribute a
            ON a.attrelid = c.conrelid AND c.conkey = ARRAY[a.attnum]
            WHERE c.contype = 'f' AND a.attname = 'catid' AND c.conrelid = "
            . $db->quote($db->quoteName($db->getPrefix() . 'jtforum_topics')) . "::regclass AND c.confrelid = "
            . $db->quote($db->quoteName($db->getPrefix() . 'categories')) . '::regclass';
        if (!$db->setQuery($fk)->loadResult()) {
            $db->setQuery('ALTER TABLE #__jtforum_topics ADD FOREIGN KEY (catid) REFERENCES #__categories (id) ON DELETE RESTRICT')->execute();
        }
    }

    public function postflight(string $type, InstallerAdapter $adapter): bool
    {
        if (in_array($type, ['install', 'update'], true)) {
            $this->ensureMysqlSchema();
            $this->ensurePostgresSchema();
        }
        if ($type === 'update') {
            // CLI upgrades may still have the old extension namespace map.
            $helpers = $adapter->getParent()->getPath('extension_administrator') . '/src/Helper/';
            require_once $helpers . 'WritePolicy.php';
            require_once $helpers . 'TopicAlias.php';
            TopicAlias::backfill($this->getDatabase());
        }

        return true;
    }
};
