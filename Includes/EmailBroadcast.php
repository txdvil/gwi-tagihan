<?php

namespace GwiTagihan\Includes;

use Jenssegers\Blade\Blade;

class EmailBroadcast
{
    public string $subject;

    public string $email;

    public string $view;

    public array $parameters;

    private Blade $blade;

    public function __construct( string $subject = '', string $email = '', string $view = '', array $parameters = [  ] )
    {
        $this->subject    = $subject;
        $this->email      = $email;
        $this->view       = $view;
        $this->parameters = $parameters;
        $this->blade      = new Blade( plugin_dir_path( __DIR__ ) . 'resources/views', plugin_dir_path( __DIR__ ) . 'resources/cache' );
    }

    public function send()
    {
        $html = $this->blade->make( $this->view, $this->parameters )->render();

        return (bool) wp_mail( $this->email, $this->subject, $html, [
            'Content-Type: text/html; charset=UTF-8',
        ] );
    }
}
