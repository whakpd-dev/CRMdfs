@inject('birthdayVisibility', 'App\Services\BirthdayVisibilityService')
@foreach($nodes as $node)
    @php
        $subdivision = $node['subdivision'];
        $isNetwork = $birthdayVisibility->isNetworkSubdivision($subdivision);
    @endphp
    <div class="birthday-branch-node {{ $isNetwork ? 'birthday-branch-network' : '' }}" style="padding-left: {{ $depth * 1.25 }}rem;">
        <div class="custom-control custom-checkbox mb-1">
            <input type="checkbox" class="custom-control-input birthday-branch-checkbox"
                   id="birthday_branch_{{ $subdivision->id }}"
                   name="birthday_branch_ids[]"
                   value="{{ $subdivision->id }}"
                   {{ in_array($subdivision->id, old('birthday_branch_ids', $selectedBranchIds), true) ? 'checked' : '' }}>
            <label class="custom-control-label {{ $isNetwork ? 'font-weight-bold' : '' }}" for="birthday_branch_{{ $subdivision->id }}">
                {{ $subdivision->name }}
            </label>
        </div>
        @if(!empty($node['children']))
            @include('profile.partials.birthday-branch-tree', [
                'nodes' => $node['children'],
                'depth' => $depth + 1,
                'selectedBranchIds' => $selectedBranchIds,
            ])
        @endif
    </div>
@endforeach
