# The Santa Puzzle

Team: TheSantaPuzzle (Joe Turner and Shozab Mirza)
Version we picked: Santa's Workshop
Track: Undergraduate (CSC 4370)

The question, speaker and timestamp index for our video is at the bottom of [Presentation_Notes.md](docs/Presentation_Notes.md#timestamps).

- Codd site: https://codd.cs.gsu.edu/~jturner178/WEB/PW/PW3/index.php
- GitHub: this repository
- Video: Project3_TheSantaPuzzle_CSC4370 (link is in our iCollege submission)

![Main game screen](docs/screenshots/01_main_1440.png)

## What it is
The Santa Puzzle is a Christmas sliding puzzle. You help Santa get ready for Christmas by putting the pictures back together. We wanted something simple that still had different difficulty levels and a reason to keep coming back, so we added a little story, gifts, magic tokens and a leaderboard.

## How to play
Pick a picture, a board size and a difficulty, then hit New Game. Click any tile in the same row or column as the empty space and everything between it and the empty space slides over. Each click counts as one move. You win when the picture is back together and the empty space is in the bottom right corner. Reset puts the board back to how it started.

You can also play with just the keyboard. Tab to a tile and press Enter, or use the arrow keys to slide a tile into the empty space.

## Features (version 1.7)
- 3 pictures (Workshop, Village, Sleigh) and 5 board sizes (3x3, 4x4, 6x6, 8x8, 10x10)
- Easy, normal and hard (the board gets shuffled with 5, 12 or 24 moves, and more on big boards: 3 times as many on 6x6, 5 times on 8x8 and 8 times on 10x10), plus an adaptive mode that picks the difficulty based on your last 3 finished games
- Timer, move counter, reset, a few hints, 5 second picture previews and magic tokens
- Christmas music you can turn on and a sound when you win
- Day and night theme, gifts, magic and a 3 part story
- Accounts, saved games, a leaderboard, puzzle popularity, your own stats by board size, difficulty history and request timing

## Screenshots
| Screen | Image |
|---|---|
| Main game (desktop) | ![Main game desktop](docs/screenshots/01_main_1440.png) |
| Main game (phone, 390px) | ![Main game phone](docs/screenshots/07_main_390.png) |
| Finished puzzle with rewards | ![Finished puzzle](docs/screenshots/11_completed_signed_in_1440.png) |
| Night theme | ![Night theme](docs/screenshots/04_night_theme_1440.png) |
| 10x10 on a phone | ![10x10 on a phone](docs/screenshots/08_10x10_390.png) |
| Leaderboard and stats | ![Leaderboard](docs/screenshots/12_leaderboard_1440.png) |



## How it works
```text
index.php + style.css (page and controls)
          |
          v
 game.js (clicks, drawing the board, requests) <--> engine.js (move rules)
          | JSON
          v
 api/game.php / api/scores_save.php
          | db.php (prepared SQL with PDO)
          v
 MySQL: santa_users, santa_games, santa_gifts
          ^
          |
 api/scores_list.php (GET scores and popularity as JSON)
          ^
          |
 leaderboard.js (loads the scores, shows timing)
          ^
          |
 leaderboard.php (the page and your own history)
```
The board is just an array of numbers and 0 is the empty space. A move only counts if the tile is in the same row or column as the empty space. `legalMove()` checks that and `slide()` actually moves the tiles. When you're logged in, PHP checks that the game is yours and replays every move you made before it saves your score, so nobody can just send in a fake score. Guest games only stay in memory while the page is open and don't go on the leaderboard.

| Table | What it holds |
|---|---|
| santa_users | Username, password hash, magic, story progress and theme |
| santa_games | Who played, picture, size, difficulty, starting board, the way back to solved, every move, hints used and status |
| santa_gifts | The gifts each player has earned (no duplicates) |

`account.php` handles login and register and makes sure the username, password and token are actually text. `leaderboard.js` calls `api/scores_list.php`, which sends back finished games grouped by picture, size, difficulty and whether you used help, sorted by fewest moves, then fastest time. It also sends back popularity counts and how long the server took. `leaderboard.php` works out your own stats. Completion rate is finished games divided by finished plus abandoned games, so a game you're still playing doesn't count against you. The tables are in `database/schema.sql`.

## Setup
To try it locally as a guest, run `php -S localhost:8000` in the project folder and go to `http://localhost:8000/index.php`.

For Codd:
1. Get on the GSU VPN and copy the project into your Codd web folder.
2. Load the tables into your assigned database: `mysql -u YOUR_DB_USER -p YOUR_DB_NAME < database/schema.sql` (add `-h` if your host isn't localhost). Don't make a new database.
3. Give PHP the database info. The code reads `PUZZLE_DB_HOST`, `PUZZLE_DB_PORT`, `PUZZLE_DB_NAME`, `PUZZLE_DB_USER` and `PUZZLE_DB_PASS`, or a private config file outside the web folder that `PUZZLE_CONFIG` points to. On Codd we used the private config file. One thing that tripped us up: PHP could connect from the terminal but not from the website, because the website runs as the Apache account and Apache couldn't read our config file. We fixed it by using an ACL to give Apache read access to just that file. If you get a database error on the site but not in the terminal, check this first.
4. Make sure PDO MySQL, mysqli and mbstring are turned on.
5. Open the site, make a test account, solve a puzzle, check the leaderboard and then look for the row in the MySQL command line.

We never put passwords or config files on GitHub or in screenshots.

## Tests
- `node tests/engine_test.js` checks the move rules, 600 shuffles and the adaptive difficulty math
- `node tests/shuffle_compare.js 200 4` compares a random shuffle with our shuffle (more in the journal)
- `php -l` on every PHP file

All the results are in [Testing.md](docs/Testing.md).

## Known issues
- Guest progress is gone when you reload.
- The hint just walks you back the way the board was shuffled. It's not always the shortest way.
- If a move request times out after the server already saved it, the page and the server can get out of sync. The game tells you to start a new one if that happens.
- On 3x3 and 4x4, an easy board can end up only 1 or 2 moves from solved because some of the shuffle moves cancel each other out. Big boards get a lot more shuffle moves now, so it's much less likely there.
- On a phone the 10x10 tiles are about 32px wide, which is pretty small to tap.
- On Codd, Apache reads our database config file through an ACL. Codd is a shared server, so we still need to check that this doesn't let other users' scripts read our database password.

## Who did what
- Joe Turner: the game code (JavaScript, PHP and SQL), the leaderboard and stats, the database setup and putting it on Codd. He also put the bug fixes into version 1.7.
- Shozab Mirza: I made versions 1.2 and 1.3 of the game. I also wrote and organized the docs (README, journal, testing, presentation notes and slides), tested version 1.4 and 1.7 on a local server with a real database, found the time zone bug and the page reload bug and sent Joe a fix, wrote the shuffle comparison test, took the screenshots and tracked down the media credits.
- Both of us: the proposal, getting the database working on Codd, and the video.

## Credits
**Music**
- christmas.mp3: "Carol Of The Bells (Celtic Version)" by Alexander Nakarada, licensed under CC BY 4.0 (https://creativecommons.org/licenses/by/4.0/). From https://alexandernakarada.bandcamp.com
- winner.mp3: sound effect provided by Joe Turner for this project. We don't have the original source link.

**Pictures**
- workshop.jpg, village.jpg and sleigh.jpg: Christmas pictures provided by Joe Turner for this project. We don't have the original source links.
- background.jpg: watercolor winter forest picture provided by Joe Turner. Its file info describes it as a stock image, and we don't have the original source link.

We only use these pictures and sounds for this class project.

**Course stuff:** Project 3 Winter Workshop guide, Q&A guide, grading rubric, submission guide and the example schema we were given.


## Other docs
- [Development journal](docs/Development_Journal.md)
- [Testing](docs/Testing.md)
- [Presentation notes](docs/Presentation_Notes.md)
- [PowerPoint](docs/The_Santa_Puzzle.pptx)
- [Screenshots](docs/screenshots/)
