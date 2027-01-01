import os,json,subprocess,sqlite3,pathlib
queries=json.loads(subprocess.check_output([os.environ['PHP'],'tests/community.php']))
for driver in ['mysql','postgresql']:
    db=sqlite3.connect(':memory:')
    sql=pathlib.Path('com_jtforum/admin/sql/updates/'+driver+'/1.4.0.1.sql').read_text()
    assert sql in pathlib.Path('com_jtforum/admin/sql/install.'+driver+'.utf8.sql').read_text()
    if driver == "mysql":
        # SQLite has no MySQL table storage options. Check them before running the portable DDL.
        options = " ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci"
        assert sql.count(options) == 2
        sql = sql.replace(options, "")
    db.executescript(sql.replace('#__','')*2)
    db.executescript("""
    CREATE TABLE jtforum_topics(id,catid,title,state,user_id,body,created,accepted_post_id DEFAULT 0);
    CREATE TABLE jtforum_signals(user_id,topic_id,post_id,kind,sent_at);
    CREATE TABLE jtforum_posts(id,topic_id,state,user_id,body,created);
    CREATE TABLE jtforum_subscriptions(user_id,target_id,target_type);
    CREATE TABLE session(userid,time,client_id);
    INSERT INTO jtforum_topics(id,catid,title,state,user_id,body,created) VALUES (4,5,'public',1,1,'test',1),(5,6,'private',1,2,'@Alice',2),(6,5,'pending',0,2,'@Alice',3),(7,5,'mention',1,2,'@Alice',4);
    INSERT INTO jtforum_posts VALUES(1,4,1,2,'answer',2),(2,4,0,2,'hidden',5),(3,5,1,2,'@Alice',6);
    """)
    results=[db.execute(q).fetchall() for q in queries]
    assert results[1]==[(2,1)] and [r[0] for r in results[3]]==[7,4],results
    assert db.execute("select user_id,topic_id from jtforum_seen").fetchall()==[(1,0)]
print('Community SQL fixture, visibility, approval, mute and read marker OK')
