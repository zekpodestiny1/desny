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
    const source=btn.closest('.post-detail')||document.querySelector('#share-card-'+btn.dataset.downloadCard)?.closest('.post-detail');
    if(!source){window.alert('The post content could not be found. Open the full post and try again.');return;}
    const clone=source.cloneNode(true);
    clone.querySelector('.post-actions')?.remove();
    clone.querySelectorAll('[hidden]').forEach(el=>el.remove());
    // Copy the browser's actual rendered styles into the export so the image mirrors the post on DESNY.
    const copyStyles=(original,copy)=>{
      if(original.nodeType!==1||copy.nodeType!==1)return;
      const computed=getComputedStyle(original);
      let css='';
      for(let i=0;i<computed.length;i++){const key=computed[i];css+=key+':'+computed.getPropertyValue(key)+';';}
      copy.setAttribute('style',css);
      const a=original.children,b=copy.children;
      for(let i=0;i<a.length;i++)if(b[i])copyStyles(a[i],b[i]);
    };
    copyStyles(source,clone);
    clone.style.width='780px';
    clone.style.maxWidth='none';
    clone.style.height='auto';
    clone.style.overflow='visible';
    clone.style.margin='0';
    clone.style.boxSizing='border-box';
    clone.querySelectorAll('img').forEach(img=>{img.style.maxWidth='100%';img.style.height='auto';});
    const stage=document.createElement('div');
    stage.style.cssText='position:fixed;left:-12000px;top:0;width:780px;background:#fff;z-index:-1;overflow:visible;';
    stage.append(clone);document.body.append(stage);
    try{
      await document.fonts.ready;
      await Promise.all([...clone.querySelectorAll('img')].map(img=>img.decode?img.decode().catch(()=>{}):Promise.resolve()));
      const height=Math.ceil(clone.getBoundingClientRect().height);
      if(!height)throw new Error('The post could not be measured.');
      const html='<div xmlns="http://www.w3.org/1999/xhtml" style="width:780px;background:#fff;">'+clone.outerHTML+'</div>';
      const svg='<svg xmlns="http://www.w3.org/2000/svg" xmlns:xhtml="http://www.w3.org/1999/xhtml" width="780" height="'+height+'" viewBox="0 0 780 '+height+'"><foreignObject width="780" height="'+height+'">'+html+'</foreignObject></svg>';
      const blob=new Blob([svg],{type:'image/svg+xml;charset=utf-8'}),url=URL.createObjectURL(blob);
      try{
        const image=new Image();
        await new Promise((resolve,reject)=>{image.onload=resolve;image.onerror=()=>reject(new Error('This browser could not render the post card.'));image.src=url;});
        const scale=2,canvas=document.createElement('canvas');canvas.width=780*scale;canvas.height=height*scale;
        const context=canvas.getContext('2d');context.fillStyle='#fff';context.fillRect(0,0,canvas.width,canvas.height);context.scale(scale,scale);context.drawImage(image,0,0,780,height);
        const png=await new Promise((resolve,reject)=>canvas.toBlob(value=>value?resolve(value):reject(new Error('PNG export failed.')),'image/png'));
        const downloadUrl=URL.createObjectURL(png),a=document.createElement('a');a.download='desny-post-'+btn.dataset.downloadCard+'.png';a.href=downloadUrl;a.click();setTimeout(()=>URL.revokeObjectURL(downloadUrl),30000);
      }finally{URL.revokeObjectURL(url);}
    }catch(error){window.alert('Could not create the full post card: '+(error.message||'Please try again in Chrome.'));}
    finally{stage.remove();}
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