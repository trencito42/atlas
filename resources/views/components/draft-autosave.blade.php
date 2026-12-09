@props([
  'key'=>null,
  'selector'=>'textarea',
  'interval'=>5000,
  'clearOnSubmit'=>true,
])
@php($draftKey = $key ?? (request()->route()?->getName() . ':' . (request('id') ?? 'new')))
<script>
(() => {
  const DRAFT_KEY = @json($draftKey);
  const FIELD_SELECTOR = @json($selector);
  const SAVE_INTERVAL = {{ (int)$interval }};
  let field, dirty = false, lastContent = '', timer;

  function csrf(){ const m=document.querySelector('meta[name="csrf-token"]'); return m?m.content:''; }
  function log(msg){ /* console.debug('[Draft]', msg); */ }

  async function loadDraft(){
    try {
      const res = await fetch(`/drafts?key=${encodeURIComponent(DRAFT_KEY)}`);
      if(!res.ok) return;
      const data = await res.json();
      if(data && data.content && field && !field.value){ field.value = data.content; lastContent = data.content; }
    }catch(e){ }
  }

  async function saveDraft(){
    if(!dirty || !field) return; 
    const content = field.value || '';
    if(content === lastContent) { dirty = false; return; }
    try {
      const res = await fetch('/drafts', { method:'POST', headers:{ 'Content-Type':'application/json','X-CSRF-TOKEN': csrf() }, body: JSON.stringify({ key: DRAFT_KEY, content }) });
      if(res.ok){ lastContent = content; dirty = false; }
    }catch(e){ }
  }

  function schedule(){ if(timer) clearInterval(timer); timer = setInterval(saveDraft, SAVE_INTERVAL); }

  window.addEventListener('beforeunload', () => { if(dirty) navigator.sendBeacon && navigator.sendBeacon('/drafts', new Blob([JSON.stringify({ key: DRAFT_KEY, content: field.value||'' })], { type:'application/json'})); });

  document.addEventListener('DOMContentLoaded', () => {
    field = document.querySelector(FIELD_SELECTOR);
    if(!field) return;
    loadDraft();
    field.addEventListener('input', () => { dirty = true; });
    schedule();
    @if($clearOnSubmit)
    const form = field.closest('form');
    if(form){ form.addEventListener('submit', async () => { try { await fetch('/drafts', { method:'DELETE', headers:{ 'Content-Type':'application/json','X-CSRF-TOKEN':csrf() }, body: JSON.stringify({ key: DRAFT_KEY }) }); } catch(e){} }); }
    @endif
  });
})();
</script>