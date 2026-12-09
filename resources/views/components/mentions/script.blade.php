<script>
// Mentions autocomplete script (dropdown) - include once per page
(function(){
  if (window.attachMentionAutocomplete) return; // prevent duplicate definitions

  function escapeHtml(str){
    return (str || '').replace(/[&<>"']/g, s => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;','\'':'&#39;'}[s]));
  }

  function positionDropdown(drop, textarea){
    const rect = textarea.getBoundingClientRect();
    // place near caret line by default at bottom-left of textarea
    drop.style.position = 'fixed';
    drop.style.left = (rect.left + 12) + 'px';
    drop.style.top = (rect.bottom + 4) + 'px';
    drop.style.width = Math.min(rect.width - 24, 360) + 'px';
    drop.style.zIndex = 9999;
  }

  async function fetchUsers(q){
    try{
      const res = await fetch(`/mentions/search?q=${encodeURIComponent(q)}`, { credentials: 'same-origin' });
      if(!res.ok) return [];
      return await res.json();
    }catch(e){ return []; }
  }

  window.attachMentionAutocomplete = function(textareaId, opts){
    opts = Object.assign({ canMention: true, minChars: 1 }, opts || {});
    if (!opts.canMention) return; // do not attach if not allowed
    const ta = document.getElementById(textareaId);
    if(!ta) return;

    let debounce, open = false, items = [], activeIndex = -1, lastQuery = '';
    const drop = document.createElement('div');
    drop.className = 'hidden bg-zinc-900/95 backdrop-blur border border-zinc-700 rounded-xl shadow-2xl overflow-hidden';
    drop.innerHTML = '<div class="p-2 text-sm text-zinc-400">Type to search users…</div>';
    document.body.appendChild(drop);

    function close(){ drop.classList.add('hidden'); open=false; activeIndex=-1; items=[]; lastQuery=''; }
    function openIfNeeded(){ if(!open){ positionDropdown(drop, ta); drop.classList.remove('hidden'); open=true; } }

    function render(){
      if(!items.length){ drop.innerHTML = '<div class="p-2 text-sm text-zinc-400">No matches</div>'; return; }
      const html = items.map((u,i)=>`
        <button type="button" data-i="${i}" class="flex items-center w-full text-left px-3 py-2 text-sm hover:bg-zinc-800 ${i===activeIndex?'bg-zinc-800':''}">
          <span class="material-icons !text-base mr-2 text-orange-400">person</span>
          <span class="text-white font-medium">@${escapeHtml(u.name)}</span>
        </button>`).join('');
      drop.innerHTML = html;
      Array.from(drop.querySelectorAll('button[data-i]')).forEach(btn => {
        btn.addEventListener('click', ()=>{ const idx = parseInt(btn.getAttribute('data-i'),10); select(items[idx]); });
      });
    }

    function currentToken(){
      const pos = ta.selectionEnd || 0;
      const before = (ta.value || '').slice(0, pos);
      const m = before.match(/(^|\s)@([A-Za-z0-9_\.\-]{1,32})$/);
      if(!m) return null;
      const start = pos - (m[2].length + 1);
      return { q: m[2], start, end: pos };
    }

    async function update(){
      const tok = currentToken();
      if(!tok || tok.q.length < opts.minChars){ close(); return; }
      if(tok.q === lastQuery && open){ return; }
      lastQuery = tok.q;
      openIfNeeded();
      items = await fetchUsers(tok.q);
      activeIndex = items.length ? 0 : -1;
      render();
      positionDropdown(drop, ta);
    }

    function select(user){
      const tok = currentToken(); if(!tok) return;
      const prefix = (ta.value || '').slice(0, tok.start);
      const suffix = (ta.value || '').slice(tok.end);
      const ins = '@' + user.name + ' ';
      const newVal = prefix + ins + suffix;
      const caret = (prefix + ins).length;
      ta.value = newVal;
      ta.focus();
      ta.setSelectionRange(caret, caret);
      close();
      // Trigger input event for any preview logic
      ta.dispatchEvent(new Event('input', { bubbles: true }));
    }

    function onKeyDown(e){
      if(!open) return;
      if(e.key === 'ArrowDown'){ e.preventDefault(); if(items.length){ activeIndex = (activeIndex+1) % items.length; render(); } }
      else if(e.key === 'ArrowUp'){ e.preventDefault(); if(items.length){ activeIndex = (activeIndex-1+items.length) % items.length; render(); } }
      else if(e.key === 'Enter'){ if(activeIndex>=0){ e.preventDefault(); select(items[activeIndex]); } }
      else if(e.key === 'Escape'){ e.preventDefault(); close(); }
    }

    function onInput(){ clearTimeout(debounce); debounce = setTimeout(update, 120); }

    function onClickOutside(e){ if(!drop.contains(e.target) && e.target !== ta){ close(); } }

    ta.addEventListener('input', onInput);
    ta.addEventListener('keydown', onKeyDown);
    window.addEventListener('resize', ()=>{ if(open){ positionDropdown(drop, ta); } });
    document.addEventListener('click', onClickOutside);
  }
})();
</script>
