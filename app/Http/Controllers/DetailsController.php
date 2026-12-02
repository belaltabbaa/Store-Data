<?php

namespace App\Http\Controllers;

use App\Http\Requests\DetailFilterRequest;
use App\Http\Requests\DetailRequest;
use App\Models\Details;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class DetailsController extends Controller
{
    public function myDetails(DetailFilterRequest $request)
    {
        $filters = $request->validated();
        unset($filters['user_id']);
        $details = $request->user()->details()->filter($filters)->latest('id')->paginate(20)->withQueryString();

        return view('details.my_details', compact('details'));
    }

    public function index(DetailFilterRequest $request)
    {
        $query = Details::with('user')->filter($request->validated());
        $filteredCount = (clone $query)->count();
        $details = $query->latest('id')->paginate(20)->withQueryString();
        $users = User::orderBy('name')->get(['id', 'name']);
        $dailyDate = $request->input('date') ?: now()->toDateString();
        $dailyCount = Details::whereDate('date', $dailyDate)->count();

        return view('details.index', compact('details', 'users', 'dailyCount', 'dailyDate', 'filteredCount'));
    }

    public function create()
    {
        return view('details.create');
    }

    public function store(DetailRequest $request)
    {
        DB::transaction(fn () => $request->user()->details()->create($request->validated() + ['date' => now()->toDateString()]));

        return redirect()->route('details.create')->with('success', 'تم حفظ العائدية بنجاح وربطها باسمك.');
    }

    public function show(Details $detail)
    {
        $detail->load(['user', 'updatedBy', 'activities.user']);

        return view('details.show', compact('detail'));
    }

    public function edit(Details $detail)
    {
        return view('details.edit', compact('detail'));
    }

    public function update(DetailRequest $request, Details $detail)
    {
        DB::transaction(fn () => $detail->update($request->validated() + ['updated_by' => $request->user()->id]));

        return redirect()->route('details.index')->with('success', 'تم تحديث العائدية مع الحفاظ على اسم الموظف الذي سجّلها.');
    }

    public function destroy(Details $detail)
    {
        DB::transaction(fn () => $detail->delete());

        return redirect()->route('details.index')->with('success', 'تم نقل العائدية إلى الأرشيف. يمكنك استعادتها لاحقاً.');
    }

    public function archive(DetailFilterRequest $request)
    {
        $details = Details::onlyTrashed()->with('user')->filter($request->validated())->latest('deleted_at')->paginate(20)->withQueryString();
        $users = User::orderBy('name')->get(['id', 'name']);

        return view('details.archive', compact('details', 'users'));
    }

    public function restore(int $id)
    {
        $detail = Details::onlyTrashed()->findOrFail($id);
        DB::transaction(fn () => $detail->restore());

        return redirect()->route('details.show', $detail)->with('success', 'تمت استعادة العائدية مع سجل التغييرات.');
    }
}
