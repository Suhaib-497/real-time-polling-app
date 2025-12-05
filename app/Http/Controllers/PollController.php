<?php

namespace App\Http\Controllers;

use App\Events\VoteCast;
use App\Models\Poll;
use App\Models\PollOption;
use App\Models\Vote;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class PollController extends Controller
{

    public function index()
    {
        $user = Auth::user();
        $polls = $user->polls()->where('is_published', true)->with('options')->get();

        return response()->json($polls);
    }
    /**
     * Return drafts (unpublished polls) for the authenticated user.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function draft()
    {
        $user = Auth::user();
        $drafts = $user->polls()->where('is_published', false)->with('options')->get();

        return response()->json($drafts);
    }

    /**
     * Update a poll (published or unpublished) for the authenticated user.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $pollId
     * @return \Illuminate\Http\JsonResponse
     */
    public function update(Request $request, $pollId)
    {
        $user = Auth::user();
        $poll = $user->polls()->find($pollId);

        if (! $poll) {
            return response()->json(['message' => 'Poll not found'], 404);
        }
        $rules = [
            'question' => 'sometimes|nullable|string',
            'is_published' => 'sometimes|boolean',
            'options' => 'sometimes|array',
            'options.*.id' => 'nullable|integer|exists:poll_options,id',
            'options.*.option_text' => 'nullable|string',
            'options.*.delete' => 'nullable|boolean',
        ];

        $validator = Validator::make($request->all(), $rules);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $data = $validator->validated();

        // Update basic poll fields
        $pollFields = array_intersect_key($data, array_flip(['question', 'is_published']));
        if (! empty($pollFields)) {
            $poll->update($pollFields);
        }

        // Handle options if provided
        if (! empty($data['options']) && is_array($data['options'])) {
            foreach ($data['options'] as $opt) {
                // update or delete existing option
                if (! empty($opt['id'])) {
                    $option = $poll->options()->where('id', $opt['id'])->first();
                    if (! $option) {
                        // skip options that don't belong to this poll
                        continue;
                    }

                    if (! empty($opt['delete'])) {
                        $option->delete();
                        continue;
                    }

                    if (array_key_exists('option_text', $opt) && $opt['option_text'] !== null) {
                        $option->update(['option_text' => $opt['option_text']]);
                    }
                } else {
                    // create new option if option_text provided
                    if (! empty($opt['option_text'])) {
                        PollOption::create([
                            'poll_id' => $poll->id,
                            'option_text' => $opt['option_text'],
                        ]);
                    }
                }
            }
        }

        // reload relations
        $poll->load('options');

        return response()->json(['message' => 'Poll updated', 'poll' => $poll]);
    }

    /**
     * Delete a poll owned by the authenticated user (published or unpublished).
     *
     * @param  int  $pollId
     * @return \Illuminate\Http\JsonResponse
     */
    public function destroy($pollId)
    {
        $user = Auth::user();
        $poll = $user->polls()->find($pollId);

        if (! $poll) {
            return response()->json(['message' => 'Poll not found'], 404);
        }

        // delete related options first (safe even if DB has cascade)
        $poll->options()->delete();

        $poll->delete();

        return response()->json(['message' => 'Poll deleted']);
    }
    public function show($optionId)
    {
        $user = Auth::user();
        $polls = $user->polls()->with('options')->find($optionId);
        return response()->json([
            'questions' => $polls->question,
            'options' => $polls->options,
        ]);
    }
    public function store(Request $request)
    {


        $rules = [
            // allow null question for drafts; app will accept drafts without question
            'id' => 'nullable|integer',
            'question' => 'nullable|string',
            // options may be omitted for drafts
            'options' => 'nullable|array',
            'options.*.id' => 'nullable|integer|exists:poll_options,id',
            'options.*.option_text' => 'nullable|string',
            'options.*.delete' => 'nullable|boolean',
            'is_published' => 'sometimes|boolean',
        ];

        $validator = Validator::make($request->all(), $rules);

        if ($validator->fails()) {
            return response()->json([
                'errors' => $validator->errors(),

            ], 422);
        }

        $data = $validator->validated();

        $user = Auth::user();

        // If id provided and poll belongs to user, perform update
        if (! empty($data['id'])) {
            $poll = $user->polls()->find($data['id']);
            if ($poll) {
                // reuse update logic: update basic fields
                $pollFields = array_intersect_key($data, array_flip(['question', 'is_published']));
                if (! empty($pollFields)) {
                    $poll->update($pollFields);
                }

                // handle options array if present
                if (! empty($data['options']) && is_array($data['options'])) {
                    foreach ($data['options'] as $opt) {
                        if (! empty($opt['id'])) {
                            $option = $poll->options()->where('id', $opt['id'])->first();
                            if (! $option) {
                                continue;
                            }

                            if (! empty($opt['delete'])) {
                                $option->delete();
                                continue;
                            }

                            if (array_key_exists('option_text', $opt) && $opt['option_text'] !== null) {
                                $option->update(['option_text' => $opt['option_text']]);
                            }
                        } else {
                            // create new option
                            $text = is_array($opt) ? ($opt['option_text'] ?? null) : $opt;
                            if ($text !== null && $text !== '') {
                                PollOption::create([
                                    'poll_id' => $poll->id,
                                    'option_text' => $text,
                                ]);
                            }
                        }
                    }
                }

                $poll->load('options');

                return response()->json(['message' => 'Poll updated', 'poll' => $poll]);
            }
        }

        // Otherwise create new poll
        $poll = Poll::create([
            'user_id' => $user->id,
            'question' => $data['question'] ?? null,
            'is_published' => $data['is_published'] ?? false,
        ]);

        if (! empty($data['options']) && is_array($data['options'])) {
            foreach ($data['options'] as $option) {
                $text = is_array($option) ? ($option['option_text'] ?? null) : $option;
                if ($text !== null && $text !== '') {
                    PollOption::create([
                        'poll_id' => $poll->id,
                        'option_text' => $text,
                    ]);
                }
            }
        }

        return response()->json([
            'message' => 'Poll created successfully',
            'poll'    => $poll->load('options')
        ], 201);
    }

    public function vote($vote)
    {
        //        return response()->json($vote);
        $option = PollOption::find($vote);

        if (!$option) {
            return response()->json([
                'message' => 'option not found',

            ], 404);
        }




        $voteRecord = Vote::create([
            'poll_option_id' => $option->id,
        ]);
        event(new VoteCast($voteRecord));
        //        broadcast(new VoteCast($voteRecord))->toOthers();

        return response()->json([
            'message' => 'broadcasting successfully',

        ]);
    }



    public function countVotes($pollId)
    {
        // no need to override $pollId with 3
        $poll = Poll::with(['options' => function ($query) {
            $query->withCount('votes');
        }])->find($pollId);

        if (!$poll) {
            return response()->json(['error' => 'Poll not found'], 404);
        }
        $currentUrl = url()->full();
        return response()->json([
            'poll' => $poll,
            'current_url' => $currentUrl
        ]);
    }
}
