# 18 · Search, metadata and saved state

| Workload | Before SQL / models | After SQL / models |
| --- | --- | --- |
| small · chat list: search | 15 / 21 | 13 / 15 |
| small · members: search | 8 / 4 | 8 / 4 |
| large · chat list: search | 12 / 53 | 11 / 42 |
| large · members: search | 8 / 24 | 8 / 23 |

Group membership and conversation search share `ParticipantSearch`. It obtains column listings from the actual model connection and keeps them for one search. The key distinguishes connection object, database, table prefix and table. The framework schema builder resolves its connection schema. Two synthetic connections with the same table name and different searchable columns exercise this boundary. A protected column hook remains callable with the prefilled table listing.

Peer lookup may require wildcard morph discovery. The self path uses the known viewer type, which removes a second discovery query. Across all profiles metadata statements stayed at four and morph discovery fell from six to four. The session cache retains no schema information. No process-wide or persistent schema cache was introduced.

`Like` keeps literal percent, underscore and escape characters. Tests include 0, Unicode and punctuation. Server probes exercise accented text with escape characters. Leading wildcards remain substring searches and collation can vary by engine. Panel attributes and user-search callbacks still own their respective paths. Account, panel and widget keys isolate saved searches, clearing resets the list, a disabled search ignores the saved value, and the length limit remains. See ChatsSearchSessionTest and ListQueryTest. Phase 20 can evaluate alternate search indexes against this literal contract.

[Phase 06 contents](README.md)
