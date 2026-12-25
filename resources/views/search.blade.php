<form method="get" class="library-search" role="search">
<input type="search" name="q" aria-label="{{$label}}" placeholder="{{$label}}" value="{{$search}}">
<button>Search</button>
@if($search !== '')<a href="{{url()->current()}}">Clear</a>@endif
</form>
