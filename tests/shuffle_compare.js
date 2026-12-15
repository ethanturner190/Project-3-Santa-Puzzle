// D3 measurement: arbitrary Fisher-Yates permutation vs legal-move shuffle.
// Run from the project folder: node tests/shuffle_compare.js [trials] [size]
const {solvedBoard, isSolved, slide, shuffleBoard} = require('../engine.js');
const trials = Number(process.argv[2]) || 200;
const size = Number(process.argv[3]) || 4;

// Standard solvability rule for an n x n sliding puzzle with the blank finishing bottom right.
function isSolvable(board, n) {
    let tiles = board.filter(x => x !== 0);
    let inversions = 0;
    for (let i = 0; i < tiles.length; i++) {
        for (let j = i + 1; j < tiles.length; j++) {
            if (tiles[i] > tiles[j]) inversions++;
        }
    }
    if (n % 2 === 1) return inversions % 2 === 0;
    let blankRowFromBottom = n - Math.floor(board.indexOf(0) / n);
    return (inversions + blankRowFromBottom) % 2 === 1;
}
function randomPermutation(n) {
    let board = solvedBoard(n);
    for (let i = board.length - 1; i > 0; i--) {
        let j = Math.floor(Math.random() * (i + 1));
        [board[i], board[j]] = [board[j], board[i]];
    }
    return board;
}
function run(label, make) {
    let solvable = 0, alreadySolved = 0, distinct = new Set(), replayed = 0;
    let start = process.hrtime.bigint();
    let boards = [];
    for (let t = 0; t < trials; t++) boards.push(make());
    let ms = Number(process.hrtime.bigint() - start) / 1e6;
    for (let item of boards) {
        let board = item.board || item;
        if (isSolvable(board, size)) solvable++;
        if (isSolved(board)) alreadySolved++;
        distinct.add(board.join(','));
        if (item.undo) {
            let copy = board.slice();
            if (item.undo.every(i => slide(copy, size, i)) && isSolved(copy)) replayed++;
        }
    }
    return {label, trials, solvable, alreadySolved, distinct: distinct.size, reversePathWorks: boards[0].undo ? replayed : 'n/a', ms: ms.toFixed(2)};
}
let rows = [run('Arbitrary permutation', () => randomPermutation(size))];
for (let level of ['easy', 'normal', 'hard']) rows.push(run('Legal moves (' + level + ')', () => shuffleBoard(size, level)));
console.log('Board ' + size + 'x' + size + ', ' + trials + ' trials per method, Node ' + process.version + ', ' + process.platform);
console.table(rows);
