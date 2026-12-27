@extends('errors.layout')

@section('code', '500')
@section('title', 'Terjadi Gangguan Sistem')
@section('message', 'Maaf, terjadi kendala sementara di server kami. Silakan coba lagi beberapa saat lagi.')
@section('secondary_action')
  <button type="button" class="btn btn-ghost" onclick="window.location.reload()">Coba Lagi</button>
@endsection
