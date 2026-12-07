@extends('errors.layout')
@section('codigo', '403')
@section('titulo', 'No tienes acceso')
@section('mensaje', $exception->getMessage() ?: 'Tu rol no tiene permiso para entrar a esta sección.')
