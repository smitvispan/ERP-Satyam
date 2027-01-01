<details class="work-tools">
<summary>Search &amp; alerts</summary>
<div class="work-menu">
<form action="/#register" role="search">
<label>Search all permitted registers<input name="q" type="search" maxlength="100" autocomplete="off" placeholder="Reference, item or name"></label>
<button>Search</button>
</form>
<b aria-live="polite">Pending requests and open complaints</b>
<div class="work-results"></div>
<a href="{{route('profile.edit')}}">Edit profile</a>
</div>
</details>
<script>
{
const tools=document.querySelector('.work-tools'), input=tools.querySelector('input'), results=tools.querySelector('.work-results'), heading=tools.querySelector('b');
let timer,version=0;
async function refresh(){
 const id=++version,query=input.value.trim();
 heading.textContent=query?'Search results':'Pending requests and open complaints';
 results.textContent='Loading...';
 try{
 const response=await fetch('/workspace/lookup?q='+encodeURIComponent(query),{headers:{Accept:'application/json'}});
 if(!response.ok)throw Error();
 const rows=await response.json();
 if(id!==version)return;
 results.replaceChildren();
 if(!rows.length)results.textContent=query?'No matching records':'No pending alerts';
 for(const row of rows){
 const a=document.createElement('a');
 a.href='/?'+new URLSearchParams({area:row.area,id:row.id,mode:'view'});
 a.textContent=row.area+' / '+row.ref+' - '+row.title;
 results.append(a);
 }
 }catch{if(id===version)results.textContent='Unable to load records. Refresh to retry.'}
}
tools.ontoggle=()=>{if(tools.open){input.focus();refresh()}};
input.oninput=()=>{version++;clearTimeout(timer);timer=setTimeout(refresh,250)};
document.addEventListener('click',e=>{if(!tools.contains(e.target))tools.open=false});
tools.onkeydown=e=>{if(e.key==='Escape'){tools.open=false;tools.querySelector('summary').focus()}};
}
</script>