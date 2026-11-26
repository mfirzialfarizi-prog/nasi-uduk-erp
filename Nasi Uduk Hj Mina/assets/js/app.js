document.querySelectorAll('.alert').forEach(el=>setTimeout(()=>el.remove(),5000));
document.querySelectorAll('[data-confirm]').forEach(el=>el.addEventListener('click',e=>{if(!confirm(el.dataset.confirm))e.preventDefault();}));
