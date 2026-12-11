<?php

test('la page de connexion s’affiche', function () {
    $this->get(route('connexion'))->assertOk();
});

test('l’accueil renvoie vers la connexion', function () {
    $this->get('/')->assertRedirect('/connexion');
});
