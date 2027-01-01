import os,subprocess,sqlite3,json
queries=json.loads(subprocess.check_output([os.environ.get('PHP','php'),'tests/member.php']))
db=sqlite3.connect(':memory:')
db.executescript("""
CREATE TABLE jtforum_profiles(user_id,bio);
CREATE TABLE jtforum_topics(id,title,user_id,catid,state,created);
CREATE TABLE jtforum_posts(id,topic_id,user_id,state,created);
CREATE TABLE jtforum_likes(topic_id,post_id);
INSERT INTO jtforum_topics VALUES (1,'visible',5,2,1,0),(2,'private',5,3,1,0),(3,'hidden',5,2,0,0);
INSERT INTO jtforum_posts VALUES (1,1,6,1,0),(2,1,5,0,0),(3,1,5,1,0),(4,2,5,1,0),(5,3,5,1,0);
INSERT INTO jtforum_likes VALUES (1,0),(1,3),(1,2),(2,4),(3,0);
""")
rows=[db.execute(q).fetchall() for q in queries]
assert rows==[[],[(1,)],[(1,'visible',0)],[(1,)],[(1,'visible',0,3,1)],[(2,)]],rows
print("Profile visibility, reply position and likes OK")
