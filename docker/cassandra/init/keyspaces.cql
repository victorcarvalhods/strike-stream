CREATE KEYSPACE IF NOT EXISTS strike_stream WITH replication = {'class': 'SimpleStrategy', 'replication_factor': 1};
CREATE KEYSPACE IF NOT EXISTS strike_stream_test WITH replication = {'class': 'SimpleStrategy', 'replication_factor': 1};
