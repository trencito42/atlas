<div class="space-y-6">
    @foreach($widgets as $widget)
        @include($widget['view'], ['widget' => $widget])
    @endforeach
</div>