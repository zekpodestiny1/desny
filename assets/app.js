(() => {
  const $ = (s, r=document) => r.querySelector(s);
  document.querySelectorAll('.btn, .send-button, .action-button').forEach(el => {
    el.addEventListener('pointerdown', () => { if (!el.disabled) el.classList.add('pressed'); });
    ['pointerup','pointercancel','pointerleave'].forEach(ev => el.addEventListener(ev,()=>el.classList.remove('pressed')));
  });
  document.querySelectorAll('[data-copy]').forEach(btn => btn.addEventListener('click', async () => {
    try { await navigator.clipboard.writeText(btn.dataset.copy); btn.textContent='Copied ✓'; }
    catch(e) { window.prompt('Copy your private conversation link:',btn.dataset.copy); }
  }));
  document.querySelectorAll('[data-dismiss]').forEach(btn => btn.addEventListener('click',()=>{const el=document.getElementById(btn.dataset.dismiss);if(el)el.remove();}));
  document.querySelectorAll('[data-share-url]').forEach(btn => btn.addEventListener('click',async()=>{
    const url=btn.dataset.shareUrl;
    if(navigator.share){try{await navigator.share({title:document.title,url});}catch(e){}}
    else {try{await navigator.clipboard.writeText(url);btn.textContent='Link copied ✓';}catch(e){window.prompt('Copy link:',url);}}
  }));
  document.querySelectorAll('[data-download-card]').forEach(btn => btn.addEventListener('click',()=>{
    const card=document.getElementById('share-card-'+btn.dataset.downloadCard); if(!card)return;
    const title=card.dataset.title||'A note from DESNY', body=card.dataset.body||'', tags=card.dataset.hashtags||'';
    const canvas=document.createElement('canvas');canvas.width=1080;canvas.height=1080;const c=canvas.getContext('2d');
    c.fillStyle='#101827';c.fillRect(0,0,1080,1080);c.fillStyle='#2878f0';c.beginPath();c.arc(970,90,230,0,Math.PI*2);c.fill();c.fillStyle='#fff';c.beginPath();c.roundRect(65,65,950,950,42);c.fill();
    c.fillStyle='#101827';c.font='bold 34px Arial';c.fillText('desny',112,145);c.fillStyle='#2878f0';c.beginPath();c.arc(245,133,10,0,Math.PI*2);c.fill();c.fillStyle='#667085';c.font='24px Arial';c.fillText('Zekpo Destiny',112,190);c.fillStyle='#2878f0';c.beginPath();c.arc(288,182,12,0,Math.PI*2);c.fill();c.strokeStyle='#fff';c.lineWidth=3;c.beginPath();c.moveTo(282,182);c.lineTo(287,187);c.lineTo(295,177);c.stroke();c.fillStyle='#7b8494';c.font='23px Arial';c.fillText('@desny101',312,190);
    let y=310;c.fillStyle='#101827';c.font='bold 34px Arial';const maxWidth=820,lineHeight=52;const words=body.split(/\s+/);let line='';const lines=[];for(const word of words){const test=line?line+' '+word:word;if(c.measureText(test).width>maxWidth&&line){lines.push(line);line=word;}else line=test;}if(line)lines.push(line);
    const maxLines=10;lines.slice(0,maxLines).forEach((ln)=>{c.fillText(ln,112,y);y+=lineHeight;});if(lines.length>maxLines){c.fillText('…',112,y);y+=lineHeight;}
    if(tags){c.fillStyle='#2878f0';c.font='bold 23px Arial';let tagLines=[];let tl='';for(const w of tags.split(/\s+/)){let t=tl?tl+' '+w:w;if(c.measureText(t).width>maxWidth&&tl){tagLines.push(tl);tl=w;}else tl=t;}if(tl)tagLines.push(tl);y+=28;tagLines.slice(0,2).forEach(t=>{c.fillText(t,112,y);y+=34;});}
    c.fillStyle='#98a2b3';c.font='22px Arial';c.fillText('DESNY  ·  FAITH  ·  TECHNOLOGY  ·  FILM',112,930);c.fillStyle='#2878f0';c.fillRect(112,960,856,5);
    const a=document.createElement('a');a.download='desny-post-'+btn.dataset.downloadCard+'.png';a.href=canvas.toDataURL('image/png');a.click();
  }));
  const history=$('#chat-history');if(history)history.scrollTop=history.scrollHeight;
  function appendIncoming(box, msg){
    const row=document.createElement('div');row.className='chat-message '+msg.sender;
    const body=document.createElement('div');body.textContent=msg.body;body.innerHTML=body.innerHTML.replace(/\n/g,'<br>');
    const time=document.createElement('time');const d=new Date(msg.created_at.replace(' ','T'));time.textContent=d.toLocaleTimeString([], {hour:'numeric',minute:'2-digit'});
    row.append(body,time);box.append(row);box.scrollTop=box.scrollHeight;
  }
  async function poll(box,url){
    let last=Number(box.dataset.lastId||0);
    try{const res=await fetch(url+'&after='+last,{credentials:'same-origin',cache:'no-store'});if(!res.ok)return;const data=await res.json();for(const m of data.messages||[]){appendIncoming(box,m);last=Math.max(last,Number(m.id));}box.dataset.lastId=String(last);}catch(e){}
  }
  const visitorChat=$('#chat-history[data-chat-token]');if(visitorChat){const token=visitorChat.dataset.chatToken;setInterval(()=>poll(visitorChat,'chat_updates.php?c='+encodeURIComponent(token)),7000);}
  const ownerChat=$('#admin-chat-history[data-conversation-id]');if(ownerChat){const cid=ownerChat.dataset.conversationId;setInterval(()=>poll(ownerChat,'chat_updates.php?id='+encodeURIComponent(cid)),7000);}
})();
