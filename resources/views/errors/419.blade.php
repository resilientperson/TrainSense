@extends('errors.layout')

@section('code', '419')
@section('title', 'Sesi Kedaluwarsa')
@section('message', 'Halaman ini sudah terlalu lama terbuka sehingga token keamanan kedaluwarsa. Muat ulang halaman lalu coba lagi.')
@section('secondary_action')
  <button type="button" class="btn btn-ghost" onclick="window.location.reload()">Muat Ulang</button>
@endsection
