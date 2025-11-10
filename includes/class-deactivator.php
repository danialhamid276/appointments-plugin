<?php

class Appointments_Deactivator {
    
    public static function deactivate() {
        flush_rewrite_rules();
    }
}