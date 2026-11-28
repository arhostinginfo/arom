{{-- (26/11/2026) Upload Plant Deployment Details popup: opened by any [data-deploy] button (its URL) with [data-po] (the PO no).
     Used on the PO list and, since 28/11/2026, on the PO page header. Include it inside @can('customer-po.edit'). --}}
@php
  $deployKb = \App\Http\Requests\Crm\DocumentRequest::maxKb('customer_po');
@endphp
<div class="overlay" id="deployLayer" hidden>
  <div class="scrim" data-deploy-x></div>
  <form class="modal" role="dialog" aria-modal="true" aria-labelledby="deployLayerT" method="POST" action="" enctype="multipart/form-data" data-saving>
    @csrf
    <input type="hidden" name="category" value="{{ \App\Http\Controllers\Crm\CustomerPoController::DEPLOY }}">
    <div class="mh"><h3 id="deployLayerT">Upload Plant Deployment Details</h3></div>
    <div class="mb">
      <p class="small muted" style="margin:0">PO <b data-deploy-po></b></p>
      <div class="field">
        <label for="deployFile">File<span class="req">*</span></label>
        <input class="inp" id="deployFile" type="file" name="file" required accept=".pdf,.jpg,.jpeg,.png,.webp,.doc,.docx,.xls,.xlsx,.csv,.txt,.eml,.msg" data-max-kb="{{ $deployKb }}" style="padding-top:6px">
        <span class="hint">PDF, image, Word, Excel, CSV, text or email. Max {{ \App\Support\UploadLimit::label($deployKb) }}. Saved with the PO as "Plant deployment details".</span>
      </div>
    </div>
    <div class="mf" style="display:flex;gap:8px;justify-content:flex-end;padding:12px 20px 18px">
      <button class="btn gh" type="button" data-deploy-x>Cancel</button>
      <button class="btn add" type="submit"><svg class="ico"><use href="#i-upload"/></svg>Submit</button>
    </div>
  </form>
</div>
<script>
(function(){
  var layer=document.getElementById('deployLayer');if(!layer)return;
  var form=layer.querySelector('form'),po=layer.querySelector('[data-deploy-po]'),file=document.getElementById('deployFile'),last=null;
  var close=function(){layer.hidden=true;if(last)last.focus()};
  document.querySelectorAll('[data-deploy]').forEach(function(b){b.addEventListener('click',function(e){
    e.stopPropagation();last=b;form.action=b.dataset.deploy;po.textContent=b.dataset.po||'';file.value='';layer.hidden=false;file.focus();
  })});
  layer.querySelectorAll('[data-deploy-x]').forEach(function(x){x.addEventListener('click',close)});
  document.addEventListener('keydown',function(e){if(e.key==='Escape'&&!layer.hidden)close()});
})();
</script>
