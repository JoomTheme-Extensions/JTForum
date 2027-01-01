# Run from repository root with PHP on PATH.
import sqlite3, json, subprocess, os
queries=json.loads(subprocess.check_output([os.getenv('PHP','php'),'tests/overview.php']))
db=sqlite3.connect(':memory:')
db.executescript("""
CREATE TABLE jtforum_topics(id,catid,title,created,state,locked,pinned);
CREATE TABLE jtforum_posts(topic_id);
INSERT INTO jtforum_posts VALUES(1),(2),(3),(8);
CREATE TABLE jtforum_reports(topic_id,state);
INSERT INTO jtforum_reports VALUES(1,0),(1,0),(2,1),(8,0);
""")
db.executemany("INSERT INTO jtforum_topics VALUES(?,?,'Test','2026-01-01',?,?,?)",
               [(i,2 if i<=6 else i-4,int(i!=2),int(i<4),int(i==1)) for i in range(1,10)])
assert db.execute(queries[0]).fetchone()==(6,1,3,1)
assert db.execute(queries[1]).fetchone()==(1,)
assert db.execute(queries[2]).fetchone()==(3,)
assert db.execute(queries[3]).fetchone()==(2,)
assert [r[0] for r in db.execute(queries[4])]==[6,5,4,3,2]
print('Overview fixture passed')
db.executescript("""
CREATE TABLE categories(id,title);
INSERT INTO categories VALUES(2,'Allowed'),(3,'Denied'),(5,'Hidden parent');
CREATE TABLE users(id,name);
ALTER TABLE jtforum_topics ADD user_id;
ALTER TABLE jtforum_topics ADD view_count;
ALTER TABLE jtforum_topics ADD accepted_post_id;
ALTER TABLE jtforum_posts ADD id;
ALTER TABLE jtforum_posts ADD state;
ALTER TABLE jtforum_posts ADD created;
ALTER TABLE jtforum_posts ADD body;
ALTER TABLE jtforum_posts ADD user_id;
UPDATE jtforum_posts SET id=rowid;
ALTER TABLE jtforum_reports ADD post_id;
ALTER TABLE jtforum_reports ADD user_id;
ALTER TABLE jtforum_reports ADD created;
ALTER TABLE jtforum_reports ADD reason;
""")
db.row_factory=sqlite3.Row
for query,n in zip(queries[5:],(6,3,3),strict=True):
 rows=db.execute(query).fetchall()
 assert len(rows)==n and all(r['category_title']=='Allowed' for r in rows)
db.executemany("INSERT INTO jtforum_posts(topic_id,id) VALUES(1,?)",[(i,) for i in range(10,40)])
assert next(r for r in db.execute(queries[6]) if r['post_id']==39)['preceding_count']==30
print('Activity lists and second page passed')
