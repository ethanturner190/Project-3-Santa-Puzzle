const el = id => document.getElementById(id);
const pictures = {mode1:'workshop',mode2:'village',mode3:'sleigh'};
let board=[], initial=[], path=[], initialPath=[], size=4, mode='mode1', difficulty='easy';
let moves=0, started=0, active=false, busy=false, gameId=null, csrf='', profile=null;
let hints=0, previews=0, assisted=false, previewTimer, hintTimer, music=false;
let finalSeconds=0;
let localResults=[], localGifts=[], localMagic=0, localStory=0;
function message(text) { el('status').textContent=text; }
async function request(action, data={}) {
    const controller=new AbortController();
    const timeout=setTimeout(()=>controller.abort(),8000);
    try {
        let url=action==='save'?'api/scores_save.php':'api/game.php';
        let options={signal:controller.signal};
        if(action) Object.assign(options,{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({action,csrf,...data})});
        let response=await fetch(url,options), result=await response.json();
        if(!response.ok || !result.ok) throw new Error(result.error || 'Request failed');
        return result;
    } catch(e) { if(e.name==='AbortError') throw new Error('Request timed out. Save not confirmed.'); throw e; }
    finally { clearTimeout(timeout); }
}
function setTheme(theme) { document.body.classList.toggle('night',theme==='night'); }
function showProfile() {
    let story=Number(gameId && profile ? profile.story : localStory);
    let magic=Number(gameId && profile ? profile.magic : localMagic);
    let gifts=gameId && profile ? profile.gifts : localGifts;
    el('accountStatus').textContent=profile?'Logged in as '+profile.username:'Guest mode - progress is only saved for this visit.';
    el('story').textContent=['Story: Santa needs help sorting the workshop. Solve the Workshop puzzle.','Story: The presents are ready! Help the Christmas Village.','Story: The village is ready. Help Santa prepare his sleigh.','Story: Christmas is saved!'][story];
    el('inventory').textContent='Gifts: '+(gifts.join(', ')||'None')+' | Magic: '+magic;
}
async function loadProfile() {
    try { let result=await request(); csrf=result.csrf; profile=result.profile||null; if(profile) setTheme(profile.theme); }
    catch(e) { profile=null; message(e.message); }
    showProfile();
}
function seconds() { return !active && started ? finalSeconds : started ? Math.floor((Date.now()-started)/1000) : 0; }
function updateStats() {
    el('stats').textContent='Moves: '+moves+' | Time: '+seconds()+' seconds | Difficulty: '+difficulty;
    el('allowance').textContent='Hints: '+hints+' | Previews: '+previews;
    if(music) el('song').volume=Math.min(.85,.25+seconds()/180);
}
function clearHelp() { clearTimeout(previewTimer); clearTimeout(hintTimer); el('previewImage').hidden=true; }
function render(focusIndex, previous) {
    let grid=el('board'); grid.innerHTML=''; grid.style.gridTemplateColumns=`repeat(${size}, minmax(0,1fr))`; grid.style.gridTemplateRows=`repeat(${size}, minmax(0,1fr))`;
    board.forEach((tile,i)=>{
        let button=document.createElement('button'); button.className='tile'; button.type='button';
        button.setAttribute('aria-label',tile?'Tile '+tile:'Empty space');
        if(!tile) { button.classList.add('blank'); button.disabled=true; }
        else {
            button.style.backgroundImage=`url(images/${pictures[mode]}.jpg)`;
            button.style.backgroundSize=`${size*100}% ${size*100}%`;
            button.style.backgroundPosition=`${((tile-1)%size)*100/(size-1)}% ${Math.floor((tile-1)/size)*100/(size-1)}%`;
            let number=document.createElement('span'); number.textContent=tile; button.append(number);
            if(legalMove(board,size,i)) button.classList.add('movable');
            button.addEventListener('click',()=>move(i));
        }
        grid.append(button);
        if(previous && tile && previous.indexOf(tile)!==i && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            let old=previous.indexOf(tile);
            button.animate([{transform:`translate(${(old%size-i%size)*100}%, ${ (Math.floor(old/size)-Math.floor(i/size))*100}%)`},{transform:'translate(0,0)'}],{duration:150});
        }
    });
    if(focusIndex!==undefined && grid.children[focusIndex] && !grid.children[focusIndex].disabled) grid.children[focusIndex].focus();
}
function setup() {
    board=initial.slice(); path=initialPath.slice(); moves=0; started=Date.now(); active=true;
    hints=previews={easy:3,normal:2,hard:1}[difficulty]; assisted=false;
    clearHelp(); el('board').classList.remove('win'); el('previewImage').src='images/'+pictures[mode]+'.jpg'; render(); updateStats();
}
async function startGame() {
    if(busy) return; busy=true; active=false; gameId=null;
    size=Number(el('size').value); mode=el('mode').value; difficulty=el('difficulty').value;
    try {
        if(profile) {
            let result=await request('start',{size,mode,difficulty}); gameId=result.id; initial=result.board; initialPath=result.undo; difficulty=result.difficulty; profile=result.profile;
        } else throw new Error('Visit-only game. Results will not be saved to MySQL.');
        message('Game started.');
    } catch(e) {
        if(difficulty==='adaptive') difficulty=nextDifficulty(profile?profile.history:localResults);
        let result=shuffleBoard(size,difficulty); initial=result.board; initialPath=result.undo;
        message(e.message+' Playing visit-only.');
    }
    setup(); showProfile(); busy=false;
}
async function resetGame() {
    if(busy||!active) return;
    busy=true;
    try { if(gameId) await request('reset',{id:gameId}); setup(); message('Original board restored.'); }
    catch(e) { message(e.message); }
    busy=false;
}
async function move(index) {
    if(!active||busy) return;
    if(!legalMove(board,size,index)) { message('That tile cannot move.'); return; }
    busy=true;
    try {
        if(gameId) await request('move',{id:gameId,index,count:moves});
        let blank=board.indexOf(0), previous=board.slice();
        slide(board,size,index); moves++;
        if(path[0]===index) path.shift(); else path.unshift(blank);
        render(blank, previous); updateStats(); message('Tile moved.');
        if(isSolved(board)) await finish();
    } catch(e) { message(e.message+' Start a new game if the request did not sync.'); }
    busy=false;
}
async function finish() {
    let elapsed=seconds(); finalSeconds=elapsed; active=false; clearHelp(); el('board').classList.add('win');
    if(music) el('winner').play().catch(()=>{});
    message('You solved the puzzle!');
    if(gameId) {
        try { let result=await request('save',{id:gameId,moves,seconds_elapsed:elapsed}); profile=result.profile; setTheme(profile.theme); message('You won! Result saved to MySQL.'); }
        catch(e) { message('Puzzle solved, but save not confirmed: '+e.message); }
    } else {
        localResults.unshift({size,moves,seconds_elapsed:elapsed,assisted}); localMagic++;
        if(mode==='mode'+(localStory+1)&&localStory<3) localStory++;
        for(let gift of ['First Puzzle',...(elapsed<=60?['Speedy Elf']:[]),...(!assisted?['Solo Solver']:[])]) if(!localGifts.includes(gift)) localGifts.push(gift);
        setTheme(elapsed<=60?'day':'night'); message('You won! Visit-only result (not saved to MySQL).');
    }
    showProfile();
}
async function help(action) {
    if(!active||busy) return;
    if(action==='hint' && !hints || action==='preview' && !previews || action==='magic' && !(gameId?Number(profile.magic):localMagic)) { message('No '+action+' left.'); return; }
    busy=true;
    try {
        if(gameId) { let result=await request(action,{id:gameId}); profile=result.profile; }
        else if(action==='magic') localMagic--;
        assisted=true;
        if(action==='preview') { previews--; el('previewImage').hidden=false; clearTimeout(previewTimer); previewTimer=setTimeout(()=>el('previewImage').hidden=true,5000); message('Preview shown for five seconds.'); }
        else if(action==='hint') { hints--; let tile=el('board').children[path[0]]; if(tile) { tile.classList.add('hint'); clearTimeout(hintTimer); hintTimer=setTimeout(()=>tile.classList.remove('hint'),5000); } message('Green tile is a suggested move.'); }
        else { let target=path[0]; busy=false; await move(target); message(active?'Magic moved a tile.':el('status').textContent); }
        showProfile(); updateStats();
    } catch(e) { message(e.message); }
    busy=false;
}
el('start').onclick=startGame; el('reset').onclick=resetGame;
el('hint').onclick=()=>help('hint'); el('preview').onclick=()=>help('preview'); el('magic').onclick=()=>help('magic');
el('theme').onclick=async()=>{ let theme=document.body.classList.contains('night')?'day':'night'; setTheme(theme); if(profile) try { await request('theme',{theme}); } catch(e) {message(e.message);} };
el('music').onclick=async()=>{ if(music) {el('song').pause(); el('winner').pause(); music=false;} else {try { await el('song').play(); music=true; } catch(e){message('Audio could not start.');}} el('music').textContent=music?'Stop Music':'Play Music'; };
el('board').addEventListener('keydown',e=>{ if(!active||!['ArrowLeft','ArrowRight','ArrowUp','ArrowDown'].includes(e.key)) return; e.preventDefault(); let z=board.indexOf(0); let i={ArrowLeft:z-1,ArrowRight:z+1,ArrowUp:z-size,ArrowDown:z+size}[e.key]; if((e.key==='ArrowLeft'&&z%size===0)||(e.key==='ArrowRight'&&z%size===size-1)) return; move(i); });
setInterval(()=>{if(active)updateStats();},250);
busy=true; loadProfile().then(()=>{busy=false; startGame();});
