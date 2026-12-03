<?php

namespace Database\Seeders;

use App\Models\Event;
use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException('DemoSeeder is restricted to local or test environments.');
        }

        foreach ([
            'admin' => 'Quản trị mẫu',
            'organizer' => 'Ban tổ chức mẫu',
            'participant' => 'Người tham dự mẫu',
        ] as $role => $name) {
            $user = User::firstOrNew(['email' => $role.'@example.test']);
            if (! $user->exists) {
                $user->name = $name;
                $user->password = 'eventhub-demo';
                $user->role = $role;
                $user->save();
            }
        }

        $organizer = User::where('email', 'organizer@example.test')->firstOrFail();
        foreach ([
            ['Workshop Thiết kế trải nghiệm', 'Thực hành phác thảo hành trình người dùng và thử nghiệm ý tưởng trong một buổi workshop tương tác.', 'Không gian sáng tạo · TP. Hồ Chí Minh', 3, 40],
            ['Buổi gặp gỡ Câu lạc bộ Sáng tạo', 'Gặp gỡ thành viên mới, chia sẻ dự án và tìm cộng sự cho hoạt động cộng đồng tiếp theo.', 'Nhà văn hóa Thanh niên · TP. Hồ Chí Minh', 5, 75],
            ['Hội thảo Công nghệ & Cộng đồng', 'Trao đổi cùng diễn giả về các dự án công nghệ mang lại giá trị cho cộng đồng.', 'Hội trường A · TP. Hồ Chí Minh', 8, 120],
        ] as [$title, $description, $location, $days, $capacity]) {
            $starts = now()->addDays($days)->setTime(2, 0);
            $event = Event::firstOrNew(['title' => $title]);
            if (! $event->exists) {
                $event->fill([
                    'description' => $description, 'location' => $location, 'capacity' => $capacity,
                    'starts_at' => $starts, 'ends_at' => $starts->copy()->addHours(2),
                    'registration_deadline' => $starts->copy()->subHours(2),
                    'checkin_opens_at' => $starts->copy()->subMinutes(30),
                ]);
                $event->organizer_id = $organizer->id;
                $event->status = 'published';
                $event->save();
            }
        }
    }
}
