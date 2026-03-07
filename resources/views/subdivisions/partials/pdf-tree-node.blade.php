<div class="subdivision level-{{ $level }}">
    <span class="subdivision-name">{{ $node->name }}</span>

    @if($node->users->isNotEmpty())
        <ul class="users-list">
            @foreach($node->users as $user)
                <li>
                    {{ $user->name }} {{ $user->surname }}
                    @if($user->position)
                        <span class="position">— {{ $user->position }}</span>
                    @endif
                </li>
            @endforeach
        </ul>
    @endif

    @if($node->children->isNotEmpty())
        @foreach($node->children as $child)
            @include('subdivisions.partials.pdf-tree-node', ['node' => $child, 'level' => $level + 1])
        @endforeach
    @endif
</div>
