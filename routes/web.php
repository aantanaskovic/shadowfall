<?php

use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Route::middleware('guest')->group(function () {
    Route::livewire('/login', 'pages::auth.login')->name('login');
    Route::livewire('/register', 'pages::auth.register')->name('register');
});

Route::middleware(['auth'])->prefix('game')->name('game.')->group(function () {
    Route::livewire('/', 'pages::game.dashboard')->name('dashboard');
    Route::livewire('/tavern', 'pages::game.tavern')->name('tavern');
    Route::livewire('/shop', 'pages::game.shop')->name('shop');
    Route::livewire('/world-map', 'pages::game.world-map')->name('world-map');
    Route::livewire('/hero', 'pages::game.hero')->name('hero');
    Route::livewire('/hero/create', 'pages::game.hero.create')->name('hero.create');
    Route::livewire('/hero/edit', 'pages::game.hero.edit')->name('hero.edit');
    Route::livewire('/options', 'pages::game.options')->name('options');
});
