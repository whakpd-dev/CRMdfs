@extends('layouts.app')
@section('title', 'Редактирование пользователя')

@push('css')
    <style>
        .col-md-6 .card {
            margin-bottom: 12px;
            border: #0c14274f 2px solid !important;
        }
    </style>
@endpush

@section('content')
    @include('modules.page-header', [
        'mainHeader' => 'Administrasia',
        'parentPage' => 'Administratorlar',
        'parentPath' => route('users.index'),
        'currentPage' => 'Administratory üýtgetmek',
    ])

    @include('partials.messages')

    <div class="row">
        <div class="col-md-12 grid-margin stretch-card">
            <div class="card">
                <div class="card-body">
                    <form method="post" action="{{ route('users.update', $user) }}" enctype="multipart/form-data"
                        autocomplete="off">
                        @csrf
                        @method('put')
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                @include('form-inputs.input', [
                                    'inputName' => 'name',
                                    'attrName' => 'name',
                                    'attrValue' => $user->name,
                                    'label' => 'Ady',
                                    'required' => true,
                                    'type' => 'text',
                                    'inputId' => 'name',
                                    'min' => false,
                                    'max' => false,
                                ])
                                @include('form-inputs.input', [
                                    'inputName' => 'username',
                                    'attrName' => 'username',
                                    'attrValue' => $user->username,
                                    'label' => 'Ulanyjy ady',
                                    'required' => true,
                                    'type' => 'text',
                                    'inputId' => 'username',
                                    'min' => false,
                                    'max' => false,
                                ])
                                @include('form-inputs.input', [
                                    'inputName' => 'phone',
                                    'attrName' => 'phone',
                                    'attrValue' => $user->phone,
                                    'label' => 'Telefon belgisi',
                                    'required' => true,
                                    'type' => 'text',
                                    'inputId' => 'phone',
                                    'min' => false,
                                    'max' => false,
                                ])

                                @include('form-inputs.input', [
                                    'inputName' => 'email',
                                    'attrName' => 'email',
                                    'attrValue' => $user->email,
                                    'label' => 'E-mail',
                                    'required' => true,
                                    'type' => 'email',
                                    'inputId' => 'email',
                                    'min' => false,
                                    'max' => false,
                                ])

                                @include('form-inputs.input', [
                                    'inputName' => 'password',
                                    'attrName' => 'password',
                                    'attrValue' => null,
                                    'label' => 'Açar sözi',
                                    'required' => false,
                                    'type' => 'password',
                                    'inputId' => 'password',
                                    'min' => false,
                                    'max' => false,
                                ])


                            </div>

                            <div class="col-md-6">
                                @include('form-inputs.role-select', [
                                    'attrValue' => $user->roles->pluck('id')->toArray(),
                                ])
                                @include('form-inputs.store-select', [
                                    'attrValue' => $user->store_id,
                                    'required' => false,
                                ])
                                @include('form-inputs.image', [
                                    'name' => 'image',
                                    'label' => 'Suraty',
                                    'image' => null,
                                    'resolution' => 'x',
                                ])
                            </div>

                            <div class="col-md-12 mt-4">
                                @include('form-items.submit', [
                                    'text' => 'Goş',
                                ])
                            </div>

                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
@push('js')
    <script>
        $('#roles, #store_id').select2();
    </script>
@endpush
