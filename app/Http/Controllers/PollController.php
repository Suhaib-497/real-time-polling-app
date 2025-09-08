<?php

namespace App\Http\Controllers;

use App\Events\VoteCast;
use App\Models\Poll;
use App\Models\PollOption;
use App\Models\Vote;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class PollController extends Controller
{

    public function store(Request $request)
    {
        $rules = [
            'question' => 'required|string',
            'options.*' => 'required|string',

        ];

        $validator = Validator::make($request->all(), $rules);

        if ($validator->fails()) {
            return response()->json([
                'errors' => $validator->errors(),

            ], 422);
        }

        $validated = $validator->validated();

        $poll = Poll::create([
            'question' => $validated['question'],
        ]);

        foreach ($validated['options'] as $option) {
            PollOption::create([
                'poll_id' => $poll->id,
                'option_text' => $option,
            ]);
        }


        return response()->json([
            'message' => 'Poll created successfully',
            'poll'    => $poll->load('options')
        ], 201);
    }

    public function vote($vote)
    {
        $option=PollOption::find($vote);

        if(!$option){
            return response()->json([
                'message'=>'option not found',
            
            ],404);
        }


        

        $voteRecord=Vote::create([
            'poll_option_id'=>$option->id,
        ]);

        broadcast(new VoteCast($voteRecord))->toOthers();

        return response()->json([
            'message'=>'broadcasting successfully',

        ]);

    }
}
