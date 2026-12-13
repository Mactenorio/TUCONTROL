@if(session('status'))
    <p class="alert alert-success auth-feedback" role="status">{{ session('status') }}</p>
@endif
@if($errors->any())
    <div class="alert alert-danger auth-feedback" role="alert">
        @foreach($errors->all() as $error)<p class="mb-0">{{ $error }}</p>@endforeach
    </div>
@endif
