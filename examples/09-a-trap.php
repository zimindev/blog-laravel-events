<?php

Post::where('is_old', true)->delete();   // observers will stay silent
Post::where('is_old', true)->get()->each->delete(); // they will work
