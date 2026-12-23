(() => {
  const $ = (s, r=document) => r.querySelector(s);
  const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  document.querySelectorAll('.btn,.send-button,.action-button,.feed-action').forEach(el=>{
    el.addEventListener('pointerdown',()=>{if(!el.disabled)el.classList.add('pressed');});
    ['pointerup','pointercancel','pointerleave'].forEach(ev=>el.addEventListener(ev,()=>el.classList.remove('pressed')));
  });
  document.querySelectorAll('.post-card').forEach(card=>{
    if(reduced)return;
    card.addEventListener('pointermove',e=>{
      if(e.pointerType==='touch')return;
      const r=card.getBoundingClientRect(),x=(e.clientX-r.left)/r.width-.5,y=(e.clientY-r.top)/r.height-.5;
      card.style.setProperty('--tilt-x',(-y*2.2).toFixed(2)+'deg');card.style.setProperty('--tilt-y',(x*2.8).toFixed(2)+'deg');
    });
    card.addEventListener('pointerleave',()=>{card.style.setProperty('--tilt-x','0deg');card.style.setProperty('--tilt-y','0deg');});
  });
  document.querySelectorAll('[data-like-post]').forEach(btn=>btn.addEventListener('click',async()=>{
    if(btn.disabled)return;btn.disabled=true;btn.classList.add('like-pop');
    const id=btn.dataset.likePost,csrf=btn.dataset.csrf,wasLiked=btn.getAttribute('aria-pressed')==='true';
    try{
      const fd=new FormData();fd.append('csrf',csrf);fd.append('action','like');fd.append('post_id',id);
      const res=await fetch('actions.php',{method:'POST',body:fd,credentials:'same-origin',headers:{'X-Requested-With':'XMLHttpRequest','Accept':'application/json'}});
      const data=await res.json();if(!res.ok||!data.ok)throw new Error('Like could not be saved');
      btn.setAttribute('aria-pressed',data.liked?'true':'false');btn.classList.toggle('is-liked',data.liked);
      const count=$('[data-like-count]',btn);if(count)count.textContent=data.count;
      if(data.liked&&!wasLiked&&!reduced){const heart=document.createElement('span');heart.className='heart-burst';heart.textContent='♥';btn.append(heart);setTimeout(()=>heart.remove(),850);}
    }catch(e){btn.setAttribute('aria-pressed',wasLiked?'true':'false');}finally{btn.disabled=false;setTimeout(()=>btn.classList.remove('like-pop'),420);}
  }));
  document.querySelectorAll('[data-copy]').forEach(btn=>btn.addEventListener('click',async()=>{
    try{await navigator.clipboard.writeText(btn.dataset.copy);btn.textContent='Copied ✓';}
    catch(e){window.prompt('Copy your private conversation link:',btn.dataset.copy);}
  }));
  document.querySelectorAll('[data-dismiss]').forEach(btn=>btn.addEventListener('click',()=>{const el=document.getElementById(btn.dataset.dismiss);if(el)el.remove();}));
  document.querySelectorAll('[data-share-url]').forEach(btn=>btn.addEventListener('click',async()=>{
    const url=btn.dataset.shareUrl;
    const title=btn.dataset.shareTitle||document.title;
    const text=btn.dataset.shareText||'Read this post on DESNY.';
    if(navigator.share){try{await navigator.share({title,text,url});}catch(e){}}
    else{try{await navigator.clipboard.writeText(title+'\n'+text+'\n'+url);btn.textContent='Post link copied ✓';}catch(e){window.prompt('Copy this post link:',url);}}
  }));
  document.querySelectorAll('[data-download-card]').forEach(btn=>btn.addEventListener('click',async()=>{
    const card=document.getElementById('share-card-'+btn.dataset.downloadCard);if(!card)return;
    const title=card.dataset.title||'A note from DESNY',body=card.dataset.body||'',tags=card.dataset.hashtags||'';
    const name=card.dataset.name||'Zekpo Destiny',handle=card.dataset.handle||'@desny101',avatar=card.dataset.avatar||'';
    const canvas=document.createElement('canvas');canvas.width=1080;canvas.height=1080;const c=canvas.getContext('2d');
    // Clean, reference-inspired quote card: portrait and identity sit together above the post.
    c.fillStyle='#fff';c.fillRect(0,0,1080,1080);
    c.fillStyle='#f5f8fc';c.fillRect(0,0,1080,12);
    let avatarImage=null;
    if(avatar){try{avatarImage=new Image();avatarImage.crossOrigin='anonymous';await new Promise((resolve,reject)=>{avatarImage.onload=resolve;avatarImage.onerror=reject;avatarImage.src=avatar;});}catch(e){avatarImage=null;}}
    const ax=110,ay=155,r=66;
    c.save();c.beginPath();c.arc(ax+r,ay+r,r,0,Math.PI*2);c.closePath();c.clip();
    if(avatarImage)c.drawImage(avatarImage,ax,ay,r*2,r*2);else{c.fillStyle='#e8eef8';c.fillRect(ax,ay,r*2,r*2);c.fillStyle='#2878f0';c.font='bold 58px Arial';c.textAlign='center';c.fillText('ZD',ax+r,ay+86);}
    c.restore();
    const identityX=275;
    c.textAlign='left';c.fillStyle='#101828';c.font='bold 43px Arial';
    let displayName=name;
    while(c.measureText(displayName).width>590&&displayName.length>8)displayName=displayName.slice(0,-2)+'…';
    c.fillText(displayName,identityX,ay+54);
    // Blue circular verification mark with a white check, matching the supplied reference.
    const badgeX=Math.min(identityX+c.measureText(displayName).width+27,920),badgeY=ay+39;
    c.fillStyle='#1d9bf0';c.beginPath();c.arc(badgeX,badgeY,18,0,Math.PI*2);c.fill();
    c.strokeStyle='#fff';c.lineWidth=4;c.lineCap='round';c.lineJoin='round';c.beginPath();c.moveTo(badgeX-8,badgeY);c.lineTo(badgeX-2,badgeY+7);c.lineTo(badgeX+9,badgeY-8);c.stroke();
    c.fillStyle='#737d8c';c.font='34px Arial';c.fillText(handle,identityX,ay+105);
    c.strokeStyle='#e7ebf0';c.lineWidth=2;c.beginPath();c.moveTo(105,330);c.lineTo(975,330);c.stroke();
    let y=425;c.fillStyle='#111827';c.font='42px Arial';const maxWidth=865,words=(title+'\n\n'+body).split(/\s+/);let line='',lines=[];
    words.forEach(word=>{const test=line?line+' '+word:word;if(c.measureText(test).width>maxWidth&&line){lines.push(line);line=word;}else line=test;});if(line)lines.push(line);
    lines.slice(0,9).forEach(ln=>{c.fillText(ln,110,y);y+=61;});
    if(tags){c.fillStyle='#2878f0';c.font='bold 26px Arial';const tagLines=[];let tl='';tags.split(/\s+/).forEach(w=>{const test=tl?tl+' '+w:w;if(c.measureText(test).width>850&&tl){tagLines.push(tl);tl=w;}else tl=test;});if(tl)tagLines.push(tl);tagLines.slice(0,2).forEach(t=>{if(y<850){y+=42;c.fillText(t,110,y);}});}
    c.fillStyle='#a0a8b5';c.font='bold 23px Arial';c.fillText('DESNY  ·  FAITH  ·  TECHNOLOGY  ·  FILM',110,955);
    c.fillStyle='#1d9bf0';c.fillRect(110,985,860,5);
    const a=document.createElement('a');a.download='desny-post-'+btn.dataset.downloadCard+'.png';a.href=canvas.toDataURL('image/png');a.click();
  }));
  const history=$('#chat-history');if(history)history.scrollTop=history.scrollHeight;
  function appendIncoming(box,msg){
    const row=document.createElement('div');row.className='chat-message '+msg.sender;
    const body=document.createElement('div');body.textContent=msg.body;body.innerHTML=body.innerHTML.replace(/\n/g,'<br>');
    const time=document.createElement('time');const d=new Date(msg.created_at.replace(' ','T'));time.textContent=d.toLocaleTimeString([],{hour:'numeric',minute:'2-digit'});row.append(body,time);box.append(row);box.scrollTop=box.scrollHeight;
  }
  async function poll(box,url){let last=Number(box.dataset.lastId||0);try{const res=await fetch(url+'&after='+last,{credentials:'same-origin',cache:'no-store'});if(!res.ok)return;const data=await res.json();for(const m of data.messages||[]){appendIncoming(box,m);last=Math.max(last,Number(m.id));}box.dataset.lastId=String(last);}catch(e){}}
  const visitorChat=$('#chat-history[data-chat-token]');if(visitorChat){const token=visitorChat.dataset.chatToken;setInterval(()=>poll(visitorChat,'chat_updates.php?c='+encodeURIComponent(token)),7000);}
  const ownerChat=$('#admin-chat-history[data-conversation-id]');if(ownerChat){const cid=ownerChat.dataset.conversationId;setInterval(()=>poll(ownerChat,'chat_updates.php?id='+encodeURIComponent(cid)),7000);}
  // Installable PWA: prompt only after the visitor has had time to use the site.
  let installEvent=null;const nudge=$('#install-nudge'),install=$('#install-app'),dismiss=$('#dismiss-install');
  const isStandalone=window.matchMedia('(display-mode: standalone)').matches||window.navigator.standalone===true;
  const isAndroid=/android/i.test(navigator.userAgent);
  const dismissed=sessionStorage.getItem('desny-install-dismissed');
  window.addEventListener('beforeinstallprompt',e=>{e.preventDefault();installEvent=e;if(nudge&&!isStandalone&&!dismissed)setTimeout(()=>{nudge.hidden=false;},1800);});
  const ios=/iphone|ipad|ipod/i.test(navigator.userAgent)&&!isStandalone;if((ios||isAndroid)&&nudge&&!dismissed)setTimeout(()=>{nudge.hidden=false;if(install)install.textContent=ios?'How to install':'Install app';},2600);
  if(install)install.addEventListener('click',async()=>{if(ios){window.alert('To install DESNY: open this page in Safari, tap Share, then choose “Add to Home Screen”.');return;}if(installEvent){installEvent.prompt();await installEvent.userChoice;installEvent=null;if(nudge)nudge.hidden=true;return;}if(isAndroid){window.alert('To install DESNY: open the browser menu (⋮) and choose “Install app” or “Add to Home screen”. If the option is missing, update Chrome and reload DESNY.');return;}window.alert('Open this site in Chrome, Edge or Safari and use the browser menu to add DESNY to your Home Screen.');});
  if(dismiss)dismiss.addEventListener('click',()=>{sessionStorage.setItem('desny-install-dismissed','1');nudge.hidden=true;});

  const notifyButton=$('#enable-notifications');
  if(notifyButton){
    const supported='serviceWorker'in navigator&&'PushManager'in window&&'Notification'in window;
    if(!supported)notifyButton.hidden=true;
    notifyButton.addEventListener('click',async()=>{
      notifyButton.disabled=true;const original=notifyButton.textContent;notifyButton.textContent='Connecting…';
      try{
        const key=document.querySelector('meta[name="desny-vapid-key"]')?.content;
        if(!key)throw new Error('Notification keys are not configured.');
        const permission=await Notification.requestPermission();if(permission!=='granted')throw new Error('Notification permission was not granted.');
        const registration=await navigator.serviceWorker.ready;
        const decode=value=>{const pad='='.repeat((4-value.length%4)%4);const raw=atob((value+pad).replace(/-/g,'+').replace(/_/g,'/'));return Uint8Array.from(raw,c=>c.charCodeAt(0));};
        let subscription=await registration.pushManager.getSubscription();
        if(!subscription)subscription=await registration.pushManager.subscribe({userVisibleOnly:true,applicationServerKey:decode(key)});
        const fd=new FormData();fd.append('csrf',document.querySelector('meta[name="desny-csrf"]')?.content||notifyButton.dataset.csrf);fd.append('subscription',JSON.stringify(subscription));
        const response=await fetch('/push.php',{method:'POST',body:fd,credentials:'same-origin'});const result=await response.json();if(!response.ok||!result.ok)throw new Error(result.error||'Could not save this device.');
        notifyButton.textContent='✓ Alerts enabled';notifyButton.classList.add('is-enabled');
      }catch(error){notifyButton.textContent=error.message||'Could not enable alerts';setTimeout(()=>{notifyButton.textContent=original;},3500);}
      finally{notifyButton.disabled=false;}
    });
  }
  if('serviceWorker' in navigator&&/^https:/.test(location.protocol)){window.addEventListener('load',()=>navigator.serviceWorker.register('/service-worker.js').catch(()=>{}));}
})();