<?php

namespace App\Http\Controllers\Teach;

use App\Models\Course;
use App\Models\Lesson;
use App\Models\Module;
use Illuminate\Http\Request;

/** Every teacher panel lookup goes through the teacher's own courses. */
trait ScopesToTeacher
{
    protected function ownCourse(Request $request, Course $course): Course
    {
        abort_unless(Course::forStaff($request->user())->whereKey($course->id)->exists(), 404);

        return $course;
    }

    protected function ownLesson(Request $request, ?Lesson $lesson): Lesson
    {
        abort_unless($lesson && Lesson::forStaff($request->user())->whereKey($lesson->id)->exists(), 404);

        return $lesson->load('module.course');
    }

    protected function ownModules(Request $request)
    {
        return Module::forStaff($request->user())->with(['course:id,title', 'batch:id,name'])->ordered()->get()
            ->sortBy(fn ($m) => $m->course?->title)->values();
    }

    protected function ownCourseOptions(Request $request)
    {
        return Course::forStaff($request->user())->orderBy('title')->pluck('title', 'id');
    }
}
