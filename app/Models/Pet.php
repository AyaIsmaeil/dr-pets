<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pet extends Model
{
    protected $fillable = ['customer_id', 'breed_id', 'category_id', 'birth_date', 'gender'];
    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }
    public function breed()
    {
        return $this->belongsTo(Breed::class);
    }
    public function category(){
        return $this->belongsTo(Category::class);
    }

}
