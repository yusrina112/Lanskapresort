<?php

namespace App\Enums;

enum Role: string
{
    case Admin = 'admin';       // pemilik / admin (login username + password)
    case Customer = 'customer'; // CS / customer (login Google)
}
