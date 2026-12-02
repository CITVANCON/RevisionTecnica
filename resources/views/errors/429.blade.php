@extends('errors::minimal')

@section('title', 'Demasiados intentos')
@section('code', '429')
@section('message', 'Has realizado demasiadas solicitudes. Espera unos minutos antes de volver a intentarlo.')