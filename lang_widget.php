<?php
// lang_widget.php — Google Translate "tanpa popup": widget Google disembunyikan total,
// pengunjung memakai tombol ID | EN buatan sendiri yang menyatu dengan desain.

/** Skrip pemuat Google Translate (taruh di <head>). */
function lang_head(): string {
    return <<<'HTML'
<script>
function googleTranslateElementInit(){new google.translate.TranslateElement({pageLanguage:'id',includedLanguages:'id,en',autoDisplay:false},'google_translate_element');}
(function(){
  var EXP='expires=Thu, 01 Jan 1970 00:00:00 GMT;max-age=0';
  // Kamus label tombol/tautan penting agar hasil terjemahan selalu tepat (tidak jadi "Enter", dll.)
  var EN={'Masuk':'Sign in','Daftar':'Sign up','Keluar':'Sign out','Buat akun':'Create account','Daftar akun':'Create account',
    'Daftar sekarang':'Sign up now','Masuk untuk mendaftar':'Sign in to register','Masuk ke portal →':'Sign in to portal →',
    'Verifikasi dan masuk →':'Verify and sign in →','Verifikasi dan masuk':'Verify and sign in'};
  function ck(){var m=document.cookie.match(/(?:^|;\s*)googtrans=([^;]*)/);return m?decodeURIComponent(m[1]):'';}
  function cur(){return /\/en$/.test(ck())?'en':'id';}
  // Hapus cookie di SEMUA kombinasi domain (host, .host, induk domain) dan path, supaya benar-benar kembali ke Indonesia.
  function clearCk(){
    var h=location.hostname.split('.'),ds=[''],i,j;
    for(i=0;i<h.length-1;i++){var d=h.slice(i).join('.');ds.push(';domain='+d,';domain=.'+d);}
    var seg=location.pathname.split('/'),ps=['/'],acc='';
    for(j=1;j<seg.length-1;j++){acc+='/'+seg[j];ps.push(acc);}
    ds.forEach(function(dm){ps.forEach(function(pt){document.cookie='googtrans=;'+EXP+';path='+pt+dm;});});
  }
  window.brinSetLang=function(l){
    if(l===cur())return;
    if(l==='en'){var v='/id/en',d=location.hostname;document.cookie='googtrans='+v+';path=/';if(d.indexOf('.')>0)document.cookie='googtrans='+v+';path=/;domain=.'+d;}
    else{clearCk();if(cur()==='en')document.cookie='googtrans=/id/id;path=/';}
    location.reload();
  };
  function fixLabels(){
    var w=document.createTreeWalker(document.body,NodeFilter.SHOW_TEXT,null),n,list=[];
    while((n=w.nextNode())){var t=n.nodeValue.replace(/\s+/g,' ').trim();if(EN.hasOwnProperty(t)&&n.parentElement&&!/^(SCRIPT|STYLE)$/.test(n.parentElement.tagName))list.push([n,t]);}
    list.forEach(function(x){x[0].nodeValue=EN[x[1]];x[0].parentElement.classList.add('notranslate');x[0].parentElement.setAttribute('translate','no');});
  }
  document.addEventListener('DOMContentLoaded',function(){
    var c=cur();document.documentElement.setAttribute('data-lang',c);
    if(c==='en')fixLabels();
    document.querySelectorAll('.lang-switch button').forEach(function(b){
      var on=b.getAttribute('data-lang')===c;b.classList.toggle('on',on);b.setAttribute('aria-pressed',on?'true':'false');
      b.addEventListener('click',function(){brinSetLang(b.getAttribute('data-lang'));});
    });
  });
})();
</script>
<script src="https://translate.google.com/translate_a/element.js?cb=googleTranslateElementInit" async defer></script>
HTML;
}

/** Tombol ID | EN + wadah Google Translate tersembunyi. */
function lang_switch(): string {
    return '<span class="lang-switch notranslate" translate="no" role="group" aria-label="Pilih bahasa"><button type="button" data-lang="id" title="Bahasa Indonesia">ID</button><button type="button" data-lang="en" title="English">EN</button></span><div id="google_translate_element" class="lang-hidden" aria-hidden="true"></div>';
}
