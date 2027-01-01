@php
    $selected = old('role') !== null ? old('rights', []) : ($record?->employeeRights() ?? []);
@endphp
<fieldset class="wide rights" id="employee-rights">
    <legend>Employee access</legend>
    <div class="bar">
        <p>Choose what this employee can see and do. Leave access covers their own requests only.</p>
        <button class="outline" type="button" id="clear-rights">Clear all</button>
    </div>
    @foreach(array_keys(config('registers')) as $moduleName)
        <div class="grant">
            <b>{{$moduleName}}</b>
            @foreach(App\Models\User::MODULE_ACTIONS as $permission)
                @continue($permission==='close' && in_array($moduleName,['Leave','Complaints'],true))
                <label>
                    <input type="checkbox" name="rights[{{$moduleName}}][]" value="{{$permission}}"
                        aria-label="{{$moduleName}} {{ucfirst($permission)}}"
                        @checked(in_array($permission,$selected[$moduleName]??[],true))>
                    {{ucfirst($permission)}}
                </label>
            @endforeach
        </div>
    @endforeach
</fieldset>
<script>
{
    const role = document.querySelector('select[name=role]');
    const panel = document.querySelector('#employee-rights');
    const sync = () => { panel.disabled = panel.hidden = role.value !== 'Employee'; };
    role.addEventListener('change', sync);
    sync();
    panel.addEventListener('change', event => {
        const box = event.target;
        const row = box.closest('.grant');
        if (box.checked) row.querySelector('input').checked = true;
        else if (box.value === 'view') row.querySelectorAll('input').forEach(input => input.checked = false);
    });
    document.querySelector('#clear-rights').onclick = () => panel.querySelectorAll('input').forEach(input => input.checked = false);
}
</script>
