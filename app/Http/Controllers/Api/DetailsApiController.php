<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\DetailFilterRequest;
use App\Http\Requests\DetailRequest;
use App\Models\Details;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class DetailsApiController extends Controller
{
    private function listing(Builder $query, array $extra = [])
    {
        $details = $query->latest('id')->paginate(20)->withQueryString();

        return response()->json([
            'status' => true,
            'data' => $details->items(),
            'pagination' => [
                'current_page' => $details->currentPage(),
                'last_page' => $details->lastPage(),
                'per_page' => $details->perPage(),
                'total' => $details->total(),
                'next_page_url' => $details->nextPageUrl(),
                'prev_page_url' => $details->previousPageUrl(),
            ],
        ] + $extra);
    }

    public function myDetail(DetailFilterRequest $request)
    {
        $filters = $request->validated();
        unset($filters['user_id']);

        return $this->listing(Details::where('user_id', $request->user()->id)->filter($filters));
    }

    public function index(DetailFilterRequest $request)
    {
        $dailyDate = $request->input('date') ?: now()->toDateString();

        return $this->listing(Details::with('user')->filter($request->validated()), [
            'dailyCount' => Details::whereDate('date', $dailyDate)->count(),
            'dailyDate' => $dailyDate,
        ]);
    }

    public function store(DetailRequest $request)
    {
        $detail = DB::transaction(fn () => $request->user()->details()->create($request->validated() + ['date' => now()->toDateString()]));

        return response()->json(['status' => true, 'message' => 'تم حفظ العائدية بنجاح.', 'data' => $detail], 201);
    }

    public function show(Details $detail)
    {
        return response()->json(['status' => true, 'data' => $detail->load(['user', 'updatedBy'])]);
    }

    public function update(DetailRequest $request, Details $detail)
    {
        DB::transaction(fn () => $detail->update($request->validated() + ['updated_by' => $request->user()->id]));

        return response()->json(['status' => true, 'message' => 'تم تحديث العائدية بنجاح.', 'data' => $detail]);
    }

    public function destroy(Details $detail)
    {
        DB::transaction(fn () => $detail->delete());

        return response()->json(['status' => true, 'message' => 'تم نقل العائدية إلى الأرشيف.']);
    }
}
