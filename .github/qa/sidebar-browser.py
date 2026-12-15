import pathlib, subprocess, tempfile, os
root=pathlib.Path.cwd()
fragment=(pathlib.Path(os.environ['RUNNER_TEMP'])/'adamtac-sidebar.html').read_text()
links=''.join('<link rel="stylesheet" href="'+(root/p).as_uri()+'">' for p in ['core/public/css/bootstrap.css','core/public/css/style.css','core/public/css/dark.css','Public/css/module.css'])
script=(root/'Public/js/module.js').as_uri()
for dark in (False,True):
  for reduced in (False,True):
    fixture='<!doctype html><html data-fs-mode="'+('dark" class="dm' if dark else 'light')+'"><head>'+links+'</head><body><ul class="sidebar-menu chats conv-list">'+fragment+'</ul><script src="'+script+'"></script><script>'
    fixture+='''
    function check() {
      var a=document.querySelector('[data-conv_id="1"]'), b=document.querySelector('[data-conv_id="2"]'), closed=document.querySelector('[data-conv_id="3"]');
      var link=a.querySelector('a'), other=b.querySelector('a');
      var reduce=matchMedia('(prefers-reduced-motion: reduce)').matches;
      var ok=a.classList.contains('active') && a.classList.contains('adamtac-yellow') &&
        getComputedStyle(a).boxShadow==='none' && getComputedStyle(link).boxShadow.indexOf('18, 52, 86')>=0 &&
        getComputedStyle(link).animationName==='none' &&
        getComputedStyle(a).getPropertyValue('--adamtac-yellow-intensity').trim()==='35' &&
        getComputedStyle(b).getPropertyValue('--adamtac-yellow-intensity').trim()==='85' &&
        getComputedStyle(other).animationName===(reduce?'none':'adamtac-native-bar') &&
        !closed.classList.contains('adamtac-row');
      document.body.setAttribute('data-initial',ok?'PASS':'FAIL');
      document.body.setAttribute('data-reduced',reduce?'yes':'no');
      var copy=b.cloneNode(true); copy.removeAttribute('style');
      b.replaceWith(copy);
      setTimeout(function(){document.body.setAttribute('data-qa',getComputedStyle(copy).getPropertyValue('--adamtac-yellow-intensity').trim()==='85'?'PASS':'FAIL');},250);
    }
    setTimeout(check,250);
    </script></body></html>'''
    with tempfile.TemporaryDirectory() as tmp:
      p=pathlib.Path(tmp)/'test.html'; p.write_text(fixture)
      cmd=['google-chrome','--headless','--no-sandbox','--disable-gpu','--allow-file-access-from-files','--disable-dev-shm-usage','--user-data-dir='+tmp+'/profile','--virtual-time-budget=1500','--dump-dom']
      if reduced: cmd+=['--force-prefers-reduced-motion']
      out=subprocess.run(cmd+[p.as_uri()],capture_output=True,text=True,timeout=45,check=True).stdout
      assert 'data-initial="PASS"' in out and 'data-qa="PASS"' in out and ('data-reduced="yes"' if reduced else 'data-reduced="no"') in out, out[-3500:]
      print('PASS actual core CSS sidebar',dark,reduced,'and live replacement')
