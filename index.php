<?php
session_start();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>The Santa Puzzle</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>

    <header>
        <h1>The Santa Puzzle</h1>
        <p>Santa's Workshop - Joe Turner and Shozab Mirza</p>

        <nav>
            <a href="index.php">Game</a> |
            <a href="leaderboard.php">Leaderboard &amp; Stats</a> |
            <a href="account.php">Account</a>
        </nav>
    </header>

    <main>
        <section>
            <h2>Christmas Puzzle</h2>
            <p>Click a tile in the same row or column as the empty space to move it. Complete the picture to win.</p>

            <p id="accountStatus">Checking account...</p>
            <p id="story"></p>
            <p id="inventory"></p>

            <!-- Game settings -->
            <div class="controls">

                <label>Picture
                    <select id="mode">
                        <option value="mode1">Santa's Workshop</option>
                        <option value="mode2">Christmas Village</option>
                        <option value="mode3">Santa's Sleigh</option>
                    </select>
                </label>

                <label>Size
                    <select id="size">
                        <option>3</option>
                        <option selected>4</option>
                        <option>6</option>
                        <option>8</option>
                        <option>10</option>
                    </select>
                </label>

                <label>Difficulty
                    <select id="difficulty">
                        <option>adaptive</option>
                        <option>easy</option>
                        <option>normal</option>
                        <option>hard</option>
                    </select>
                </label>

                <button id="start">New Game</button>
                <button id="reset">Reset</button>
                <button id="theme">Day / Night</button>
                <button id="music">Play Music</button>

            </div>

            <!-- Game stats -->
            <p id="stats">Moves: 0 | Time: 0 seconds</p>
            <p id="status" role="status" aria-live="polite">Choose your settings and start.</p>

            <!-- Puzzle and help section -->
            <div class="game-area">

                <div id="board" aria-label="Puzzle board"></div>

                <aside>
                    <h3>Help</h3>

                    <button id="preview">Preview</button>
                    <button id="hint">Hint</button>
                    <button id="magic">Use Magic</button>

                    <p id="allowance"></p>
                    <img id="previewImage" alt="Completed puzzle preview" hidden>

                    <p>Use Tab to change tiles, Enter to move, and arrow keys to slide.</p>
                </aside>

            </div>
        </section>
    </main>

    <!-- Game audio -->
    <audio id="song" src="audio/christmas.mp3" loop preload="none"></audio>
    <audio id="winner" src="audio/winner.mp3" preload="none"></audio>

    <script src="engine.js"></script>
    <script src="game.js"></script>

</body>
</html>