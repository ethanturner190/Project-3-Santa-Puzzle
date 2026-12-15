# Development Journal

This is what we actually did, in order. Earlier work doesn't have exact dates written down, so it's marked as earlier in the semester instead of guessing. The full history is in our GitHub commits.

## Timeline
| Date | Stage | Who | What happened | Proof | Next |
|---|---|---|---|---|---|
| Earlier in the semester | Planning | Joe and Shozab | Picked Santa's Workshop. Planned a 4x4 board stored as an array of 15 tiles and a blank, with a timer and rewards | Our project proposal | Get basic movement working first |
| Earlier in the semester | Basic game | Joe | Got row and column slides working. Decided to shuffle by making real moves from a solved board instead of mixing the tiles randomly, so every puzzle can actually be solved | engine.js, engine_test.js | Pictures and difficulty |
| Earlier in the semester | Features | Joe | Added the pictures, music, adaptive difficulty, gifts, magic, story and the PHP/MySQL side | GitHub commit history | Testing and cleanup |
| Earlier in the semester | Version 1.2 | Shozab | The code was looking for .webp images but the files were .jpg, so the tiles showed up blank. Switched game.js and style.css to .jpg. Also cleaned up the CSS and JS so it's easier to explain | 1.2.zip, game.js, style.css | Version 1.3 |
| Earlier in the semester | Version 1.3 | Shozab | Built on 1.2 and got the game ready for Joe to add the leaderboard and stats in 1.4 | 1.3.zip | Hand off to Joe for 1.4 |
| Dec 14, 2026 | Version 1.4 | Joe | Added leaderboard.js, the scores API, puzzle popularity and request timing. Fixed the saved profile display and bad input on the account page | 1.4.zip | Hand off to me for testing and docs |
| Dec 14, 2026 | Testing and docs | Shozab | Split the docs into separate files. Ran 1.4 on a local PHP 8.3 and MariaDB server with our schema. Ran 39 API checks and 34 browser checks. Found 2 bugs and sent Joe a fix | Testing.md, fixes_for_joe.diff, screenshots | Joe reviews the fix and puts it on Codd |
| Dec 14, 2026 | Version 1.7 | Joe | Put in the time zone fix, the page load fix and the history labels from my test. Also made big boards shuffle more (3 times on 6x6, 5 times on 8x8, 8 times on 10x10) since 5 moves barely mixed up a 10x10. db.php now looks for the private config file in Joe's Codd home folder if PUZZLE_CONFIG isn't set | 1.7.zip | I retest 1.7 |
| Dec 14, 2026 | Retest | Shozab | Ran all the same tests on 1.7. API 39/39, browser 33/34 (only the missing favicon). Saved time was right (2 seconds), adaptive picked hard, reloading didn't abandon a game | Testing.md | Record the video |
| Dec 14, 2026 | Codd database | Joe and Shozab | Connected to MariaDB on Codd and created all 3 tables. The site couldn't connect at first even though the terminal could. Found out Apache couldn't read our private config file and fixed it with an ACL. Registration worked after that and we saw 2 accounts saved in MariaDB | Testing.md (Codd column) | Check the ACL is safe on a shared server, test saved games |
| Dec 14, 2026 | Release | Both | Record the video, check all 3 links and submit | Video and iCollege submission | Done |

## Bugs I found while testing 1.4

### Bug 1: saved times were 5 hours too long
I solved a 4x4 in about 2 seconds and it saved as 18002 seconds. The save code was doing `time() - strtotime($g['started_at'])`, which mixes PHP's clock (UTC) with MySQL's (EST on my test server), so it was off by exactly 5 hours. Codd could easily have the same mismatch.

This one messed up a lot more than the leaderboard. Since every game looked slow, the theme always went to night, nobody could ever get the Speedy Elf gift and adaptive difficulty always picked easy.

The fix was to let MySQL figure out the time itself with `TIMESTAMPDIFF(SECOND, started_at, NOW())` so both times come from the same clock. After that the same test saved 2 seconds, and adaptive picked hard after 3 fast games like it should. The API checks went from 37/39 to 39/39.

### Bug 2: opening the page abandoned your game
If you were logged in, every time index.php loaded it started a brand new game in the database and marked your last one as abandoned. So just reloading or coming back from the leaderboard counted as quitting a game and dropped your completion rate.

I changed it so guests still get a board right away, but logged in players get a "Welcome back! Choose your settings and click New Game" message and a game only starts when they actually click New Game. After that, loading and reloading created 0 games and clicking New Game created 1.

### Problem on Codd: the site couldn't reach the database
After we created the 3 tables on Codd, PHP could connect to MariaDB when we ran it from the terminal, but the website couldn't. It took some troubleshooting to figure out why. When you run PHP in the terminal it runs as us, but the website runs as the Apache account, and Apache didn't have permission to read our private database config file.

We fixed it with an access control list (ACL) that gives Apache read access to that one file, instead of opening the file up to everyone. After that, registering an account on the site worked and we checked that 2 accounts were saved in MariaDB.

We still want to double check this is safe. Codd is shared, so if other students' PHP also runs as Apache, their scripts might be able to read our file too. We haven't confirmed either way yet.

### Small fix
The game history table was showing `mode1` and `0`/`1`. I changed it to show Workshop, Village or Sleigh, sizes like 4x4 and Yes/No for whether you used help.

## Why we shuffle with real moves
There are 2 ways to shuffle a board. You can mix all the tiles randomly, or you can start solved and make random legal moves, which is what we do. I wrote `tests/shuffle_compare.js` to compare them and ran it on Dec 14, 2026 (Node v22, Linux, 200 boards per method).

| Board | Method | Boards | Solvable | Different boards | Undo path works | Time (ms) |
|---|---|---:|---:|---:|---:|---:|
| 4x4 | Random mix | 200 | 103 (51.5%) | 200 | n/a | 1.12 |
| 4x4 | Legal moves, easy | 200 | 200 | 127 | 200 | 3.88 |
| 4x4 | Legal moves, normal | 200 | 200 | 195 | 200 | 6.24 |
| 4x4 | Legal moves, hard | 200 | 200 | 200 | 200 | 3.30 |
| 3x3 | Random mix | 200 | 108 (54%) | 200 | n/a | 0.62 |
| 3x3 | Legal moves, easy | 200 | 200 | 85 | 200 | 2.32 |

To check if a board could be solved I used the usual inversion count rule (odd width: inversions have to be even; even width: inversions plus the blank's row counted from the bottom has to be odd).

Basically half the random boards could never be solved, which would totally break the game. Our way was solvable every single time, and we get to keep the path back to solved, which is what hints and magic use. The downside is easy boards repeat more (only 127 different ones out of 200 on 4x4) and not every possible board is equally likely to show up. Speed didn't matter at all since both took a few milliseconds. That's also just one run, so I wouldn't treat the timing as a real benchmark.

## Looking back
What went well: shuffling with real moves meant we never had to worry about a board that can't be solved, and keeping the puzzle rules in engine.js made them easy to test without a browser.

What was hard: getting the website to talk to the database on Codd, since it worked from the terminal but not the site. The time zone bug was also tricky because nothing crashed, the numbers were just wrong.

What we'd do differently: test every build against a real database as soon as it's ready instead of close to the deadline. Both of our bugs would have been caught a lot earlier.
