@extends('errors.layout')

@section('code', '403')
@section('title', 'Akses Ditolak')
@section('heading', 'Anda Tidak Memiliki Akses')
@section('message', $exception->getMessage() ?: 'Maaf, Anda tidak memiliki izin untuk membuka halaman atau mengelola data perjalanan ini.')
