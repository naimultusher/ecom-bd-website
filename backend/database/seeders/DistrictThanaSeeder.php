<?php

namespace Database\Seeders;

use App\Models\District;
use App\Models\Thana;
use Illuminate\Database\Seeder;

class DistrictThanaSeeder extends Seeder
{
    public function run(): void
    {
        $districts = [
            // Dhaka Division (13 Districts)
            ['name' => 'Dhaka', 'bn_name' => 'ঢাকা', 'division' => 'Dhaka', 'zone' => 'inside_dhaka', 'delivery_charge' => 70, 'thanas' => [
                ['name' => 'Dhanmondi', 'bn_name' => 'ধানমন্ডি'],
                ['name' => 'Mirpur', 'bn_name' => 'মিরপুর'],
                ['name' => 'Uttara', 'bn_name' => 'উত্তরা'],
                ['name' => 'Gulshan', 'bn_name' => 'গুলশান'],
                ['name' => 'Banani', 'bn_name' => 'বনানী'],
                ['name' => 'Mohammadpur', 'bn_name' => 'মোহাম্মদপুর'],
                ['name' => 'Bashundhara R/A', 'bn_name' => 'বসুন্ধরা আবাসিক'],
                ['name' => 'Badda', 'bn_name' => 'বাড্ডা'],
                ['name' => 'Motijheel', 'bn_name' => 'মতিঝিল'],
                ['name' => 'Tejgaon', 'bn_name' => 'তেজগাঁও'],
                ['name' => 'Rampura', 'bn_name' => 'রামপুরা'],
                ['name' => 'Khilgaon', 'bn_name' => 'খিলগাঁও'],
                ['name' => 'Jatrabari', 'bn_name' => 'যাত্রাবাড়ী'],
                ['name' => 'Wari', 'bn_name' => 'ওয়ারী'],
                ['name' => 'Lalbagh', 'bn_name' => 'লালবাগ'],
                ['name' => 'Shyamoli', 'bn_name' => 'শ্যামলী'],
                ['name' => 'Farmgate', 'bn_name' => 'ফার্মগেট'],
                ['name' => 'Savar', 'bn_name' => 'সাভার', 'zone_override' => 'sub_dhaka', 'delivery_charge_override' => 100],
                ['name' => 'Ashulia', 'bn_name' => 'আশুলিয়া', 'zone_override' => 'sub_dhaka', 'delivery_charge_override' => 100],
                ['name' => 'Keraniganj', 'bn_name' => 'কেরানীগঞ্জ', 'zone_override' => 'sub_dhaka', 'delivery_charge_override' => 100],
                ['name' => 'Dhamrai', 'bn_name' => 'ধামরাই', 'zone_override' => 'sub_dhaka', 'delivery_charge_override' => 100],
                ['name' => 'Dohar', 'bn_name' => 'দোহার', 'zone_override' => 'sub_dhaka', 'delivery_charge_override' => 100],
                ['name' => 'Nawabganj', 'bn_name' => 'নবাবগঞ্জ', 'zone_override' => 'sub_dhaka', 'delivery_charge_override' => 100],
            ]],
            ['name' => 'Gazipur', 'bn_name' => 'গাজীপুর', 'division' => 'Dhaka', 'zone' => 'sub_dhaka', 'delivery_charge' => 100, 'thanas' => [
                ['name' => 'Gazipur Sadar', 'bn_name' => 'গাজীপুর সদর'],
                ['name' => 'Tongi', 'bn_name' => 'টঙ্গী'],
                ['name' => 'Kaliakair', 'bn_name' => 'কালিয়াকৈর'],
                ['name' => 'Sreepur', 'bn_name' => 'শ্রীপুর'],
                ['name' => 'Kapasia', 'bn_name' => 'কাপাসিয়া'],
                ['name' => 'Kaliganj', 'bn_name' => 'কালীগঞ্জ'],
            ]],
            ['name' => 'Narayanganj', 'bn_name' => 'নারায়ণগঞ্জ', 'division' => 'Dhaka', 'zone' => 'sub_dhaka', 'delivery_charge' => 100, 'thanas' => [
                ['name' => 'Narayanganj Sadar', 'bn_name' => 'নারায়ণগঞ্জ সদর'],
                ['name' => 'Fatullah', 'bn_name' => 'ফতুল্লা'],
                ['name' => 'Siddhirganj', 'bn_name' => 'সিদ্ধিরগঞ্জ'],
                ['name' => 'Bandar', 'bn_name' => 'বন্দর'],
                ['name' => 'Rupganj', 'bn_name' => 'রূপগঞ্জ'],
                ['name' => 'Sonargaon', 'bn_name' => 'সোনারগাঁও'],
            ]],
            ['name' => 'Tangail', 'bn_name' => 'টাঙ্গাইল', 'division' => 'Dhaka', 'zone' => 'outside_dhaka', 'delivery_charge' => 130, 'thanas' => ['Tangail Sadar', 'Kalihati', 'Mirzapur', 'Madhupur', 'Ghatail']],
            ['name' => 'Narsingdi', 'bn_name' => 'নরসিংদী', 'division' => 'Dhaka', 'zone' => 'outside_dhaka', 'delivery_charge' => 130, 'thanas' => ['Narsingdi Sadar', 'Palash', 'Shibpur', 'Raipura', 'Belabo']],
            ['name' => 'Manikganj', 'bn_name' => 'মানিকগঞ্জ', 'division' => 'Dhaka', 'zone' => 'outside_dhaka', 'delivery_charge' => 130, 'thanas' => ['Manikganj Sadar', 'Singair', 'Saturia', 'Shivalaya']],
            ['name' => 'Munshiganj', 'bn_name' => 'মুন্সীগঞ্জ', 'division' => 'Dhaka', 'zone' => 'outside_dhaka', 'delivery_charge' => 130, 'thanas' => ['Munshiganj Sadar', 'Sreenagar', 'Lohajang', 'Sirajdikhan', 'Tongibari']],
            ['name' => 'Faridpur', 'bn_name' => 'ফরিদপুর', 'division' => 'Dhaka', 'zone' => 'outside_dhaka', 'delivery_charge' => 130, 'thanas' => ['Faridpur Sadar', 'Bhanga', 'Boalmari', 'Alfadanga']],
            ['name' => 'Gopalganj', 'bn_name' => 'গোপালগঞ্জ', 'division' => 'Dhaka', 'zone' => 'outside_dhaka', 'delivery_charge' => 130, 'thanas' => ['Gopalganj Sadar', 'Tungipara', 'Kotalipara', 'Kashiani']],
            ['name' => 'Kishoreganj', 'bn_name' => 'কিশোরগঞ্জ', 'division' => 'Dhaka', 'zone' => 'outside_dhaka', 'delivery_charge' => 130, 'thanas' => ['Kishoreganj Sadar', 'Bhairab', 'Bajitpur', 'Kuliarchar']],
            ['name' => 'Madaripur', 'bn_name' => 'মাদারীপুর', 'division' => 'Dhaka', 'zone' => 'outside_dhaka', 'delivery_charge' => 130, 'thanas' => ['Madaripur Sadar', 'Shibchar', 'Kalkini', 'Rajoir']],
            ['name' => 'Rajbari', 'bn_name' => 'রাজবাড়ী', 'division' => 'Dhaka', 'zone' => 'outside_dhaka', 'delivery_charge' => 130, 'thanas' => ['Rajbari Sadar', 'Goalanda', 'Pangsha', 'Baliakandi']],
            ['name' => 'Shariatpur', 'bn_name' => 'শরীয়তপুর', 'division' => 'Dhaka', 'zone' => 'outside_dhaka', 'delivery_charge' => 130, 'thanas' => ['Shariatpur Sadar', 'Naria', 'Zajira', 'Bhedarganj']],

            // Chattogram Division (11 Districts)
            ['name' => 'Chattogram', 'bn_name' => 'চট্টগ্রাম', 'division' => 'Chattogram', 'zone' => 'outside_dhaka', 'delivery_charge' => 120, 'thanas' => ['Kotwali', 'Panchlaish', 'Agrabad', 'Halishahar', 'Nasirabad', 'Khulshi', 'Patenga', 'Pahartali', 'Hathazari', 'Sitakunda', 'Patiya']],
            ['name' => 'Cox\'s Bazar', 'bn_name' => 'কক্সবাজার', 'division' => 'Chattogram', 'zone' => 'outside_dhaka', 'delivery_charge' => 130, 'thanas' => ['Cox\'s Bazar Sadar', 'Chakaria', 'Teknaf', 'Ukhiya', 'Ramu']],
            ['name' => 'Cumilla', 'bn_name' => 'কুমিল্লা', 'division' => 'Chattogram', 'zone' => 'outside_dhaka', 'delivery_charge' => 120, 'thanas' => ['Cumilla Adarsha Sadar', 'Daudkandi', 'Laksam', 'Chandina', 'Chauddagram']],
            ['name' => 'Feni', 'bn_name' => 'ফেনী', 'division' => 'Chattogram', 'zone' => 'outside_dhaka', 'delivery_charge' => 130, 'thanas' => ['Feni Sadar', 'Chhagalnaiya', 'Daganbhuiyan', 'Sonagazi']],
            ['name' => 'Noakhali', 'bn_name' => 'নোয়াখালী', 'division' => 'Chattogram', 'zone' => 'outside_dhaka', 'delivery_charge' => 130, 'thanas' => ['Noakhali Sadar', 'Begumganj', 'Chatkhil', 'Senbagh', 'Companiganj']],
            ['name' => 'Brahmanbaria', 'bn_name' => 'ব্রাহ্মণবাড়িয়া', 'division' => 'Chattogram', 'zone' => 'outside_dhaka', 'delivery_charge' => 130, 'thanas' => ['Brahmanbaria Sadar', 'Ashuganj', 'Kasba', 'Sarail']],
            ['name' => 'Chandpur', 'bn_name' => 'চাঁদপুর', 'division' => 'Chattogram', 'zone' => 'outside_dhaka', 'delivery_charge' => 130, 'thanas' => ['Chandpur Sadar', 'Hajiganj', 'Matlab North', 'Shahrasti']],
            ['name' => 'Lakshmipur', 'bn_name' => 'লক্ষ্মীপুর', 'division' => 'Chattogram', 'zone' => 'outside_dhaka', 'delivery_charge' => 130, 'thanas' => ['Lakshmipur Sadar', 'Raipur', 'Ramganj', 'Ramgati']],
            ['name' => 'Rangamati', 'bn_name' => 'রাঙ্গামাটি', 'division' => 'Chattogram', 'zone' => 'outside_dhaka', 'delivery_charge' => 150, 'thanas' => ['Rangamati Sadar', 'Kaptai', 'Baghaichhari', 'Langadu']],
            ['name' => 'Bandarban', 'bn_name' => 'বান্দরবান', 'division' => 'Chattogram', 'zone' => 'outside_dhaka', 'delivery_charge' => 150, 'thanas' => ['Bandarban Sadar', 'Lama', 'Ruma', 'Thanchi']],
            ['name' => 'Khagrachhari', 'bn_name' => 'খাগড়াছড়ি', 'division' => 'Chattogram', 'zone' => 'outside_dhaka', 'delivery_charge' => 150, 'thanas' => ['Khagrachhari Sadar', 'Dighinala', 'Ramgarh', 'Matiranga']],

            // Rajshahi Division (8 Districts)
            ['name' => 'Rajshahi', 'bn_name' => 'রাজশাহী', 'division' => 'Rajshahi', 'zone' => 'outside_dhaka', 'delivery_charge' => 130, 'thanas' => ['Boalia', 'Rajpara', 'Motihar', 'Shah Makhdum', 'Paba', 'Godagari']],
            ['name' => 'Bogura', 'bn_name' => 'বগুড়া', 'division' => 'Rajshahi', 'zone' => 'outside_dhaka', 'delivery_charge' => 130, 'thanas' => ['Bogura Sadar', 'Sherpur', 'Shajahanpur', 'Sariakandi', 'Dupchanchia']],
            ['name' => 'Pabna', 'bn_name' => 'পাবনা', 'division' => 'Rajshahi', 'zone' => 'outside_dhaka', 'delivery_charge' => 130, 'thanas' => ['Pabna Sadar', 'Ishwardi', 'Bera', 'Sujanagar']],
            ['name' => 'Sirajganj', 'bn_name' => 'সিরাজগঞ্জ', 'division' => 'Rajshahi', 'zone' => 'outside_dhaka', 'delivery_charge' => 130, 'thanas' => ['Sirajganj Sadar', 'Ullapara', 'Shahjadpur', 'Belkuchi']],
            ['name' => 'Naogaon', 'bn_name' => 'নওগাঁ', 'division' => 'Rajshahi', 'zone' => 'outside_dhaka', 'delivery_charge' => 130, 'thanas' => ['Naogaon Sadar', 'Patnitala', 'Mohadevpur', 'Raninagar']],
            ['name' => 'Natore', 'bn_name' => 'নাটোর', 'division' => 'Rajshahi', 'zone' => 'outside_dhaka', 'delivery_charge' => 130, 'thanas' => ['Natore Sadar', 'Baraigram', 'Singra', 'Lalpur']],
            ['name' => 'Chapainawabganj', 'bn_name' => 'চাঁপাইনবাবগঞ্জ', 'division' => 'Rajshahi', 'zone' => 'outside_dhaka', 'delivery_charge' => 130, 'thanas' => ['Chapainawabganj Sadar', 'Shibganj', 'Gomastapur', 'Nachole']],
            ['name' => 'Joypurhat', 'bn_name' => 'জয়পুরহাট', 'division' => 'Rajshahi', 'zone' => 'outside_dhaka', 'delivery_charge' => 130, 'thanas' => ['Joypurhat Sadar', 'Panchbibi', 'Kalai', 'Akkelpur']],

            // Khulna Division (10 Districts)
            ['name' => 'Khulna', 'bn_name' => 'খুলনা', 'division' => 'Khulna', 'zone' => 'outside_dhaka', 'delivery_charge' => 130, 'thanas' => ['Khulna Sadar', 'Sonadanga', 'Khalishpur', 'Daulatpur', 'Dumuria']],
            ['name' => 'Jashore', 'bn_name' => 'যশোর', 'division' => 'Khulna', 'zone' => 'outside_dhaka', 'delivery_charge' => 130, 'thanas' => ['Jashore Sadar', 'Jhikargachha', 'Benapole', 'Keshabpur']],
            ['name' => 'Satkhira', 'bn_name' => 'সাতক্ষীরা', 'division' => 'Khulna', 'zone' => 'outside_dhaka', 'delivery_charge' => 130, 'thanas' => ['Satkhira Sadar', 'Tala', 'Kaliganj', 'Shyamnagar']],
            ['name' => 'Kushtia', 'bn_name' => 'কুষ্টিয়া', 'division' => 'Khulna', 'zone' => 'outside_dhaka', 'delivery_charge' => 130, 'thanas' => ['Kushtia Sadar', 'Kumarkhali', 'Bheramara', 'Daulatpur']],
            ['name' => 'Jhenaidah', 'bn_name' => 'ঝিনাইদহ', 'division' => 'Khulna', 'zone' => 'outside_dhaka', 'delivery_charge' => 130, 'thanas' => ['Jhenaidah Sadar', 'Shailkupa', 'Kaliganj', 'Kotchandpur']],
            ['name' => 'Bagerhat', 'bn_name' => 'বাগেরহাট', 'division' => 'Khulna', 'zone' => 'outside_dhaka', 'delivery_charge' => 130, 'thanas' => ['Bagerhat Sadar', 'Mongla', 'Fakirhat', 'Mollahat']],
            ['name' => 'Chuadanga', 'bn_name' => 'চুয়াডাঙ্গা', 'division' => 'Khulna', 'zone' => 'outside_dhaka', 'delivery_charge' => 130, 'thanas' => ['Chuadanga Sadar', 'Alamdanga', 'Damurhuda', 'Jibannagar']],
            ['name' => 'Magura', 'bn_name' => 'মাগুরা', 'division' => 'Khulna', 'zone' => 'outside_dhaka', 'delivery_charge' => 130, 'thanas' => ['Magura Sadar', 'Mohammadpur', 'Shalikha', 'Sreepur']],
            ['name' => 'Meherpur', 'bn_name' => 'মেহেরপুর', 'division' => 'Khulna', 'zone' => 'outside_dhaka', 'delivery_charge' => 130, 'thanas' => ['Meherpur Sadar', 'Gangni', 'Mujibnagar']],
            ['name' => 'Narail', 'bn_name' => 'নড়াইল', 'division' => 'Khulna', 'zone' => 'outside_dhaka', 'delivery_charge' => 130, 'thanas' => ['Narail Sadar', 'Kalia', 'Lohagara']],

            // Barishal Division (6 Districts)
            ['name' => 'Barishal', 'bn_name' => 'বরিশাল', 'division' => 'Barishal', 'zone' => 'outside_dhaka', 'delivery_charge' => 130, 'thanas' => ['Barishal Sadar', 'Bakerganj', 'Banaripara', 'Gournadi', 'Babuganj']],
            ['name' => 'Patuakhali', 'bn_name' => 'পটুয়াখালী', 'division' => 'Barishal', 'zone' => 'outside_dhaka', 'delivery_charge' => 130, 'thanas' => ['Patuakhali Sadar', 'Kalapara', 'Kuakata', 'Bauphal']],
            ['name' => 'Bhola', 'bn_name' => 'ভোলা', 'division' => 'Barishal', 'zone' => 'outside_dhaka', 'delivery_charge' => 140, 'thanas' => ['Bhola Sadar', 'Char Fasson', 'Lalmohan', 'Burhanuddin']],
            ['name' => 'Pirojpur', 'bn_name' => 'পিরোজপুর', 'division' => 'Barishal', 'zone' => 'outside_dhaka', 'delivery_charge' => 130, 'thanas' => ['Pirojpur Sadar', 'Bhandaria', 'Mathbaria', 'Nazirpur']],
            ['name' => 'Jhalokati', 'bn_name' => 'ঝালকাঠি', 'division' => 'Barishal', 'zone' => 'outside_dhaka', 'delivery_charge' => 130, 'thanas' => ['Jhalokati Sadar', 'Nalchity', 'Rajapur', 'Kathalia']],
            ['name' => 'Barguna', 'bn_name' => 'বরগুনা', 'division' => 'Barishal', 'zone' => 'outside_dhaka', 'delivery_charge' => 130, 'thanas' => ['Barguna Sadar', 'Amtali', 'Betagi', 'Patharghata']],

            // Sylhet Division (4 Districts)
            ['name' => 'Sylhet', 'bn_name' => 'সিলেট', 'division' => 'Sylhet', 'zone' => 'outside_dhaka', 'delivery_charge' => 130, 'thanas' => ['Sylhet Sadar', 'Zindabazar', 'Amberkhana', 'South Surma', 'Beanibazar', 'Golapganj']],
            ['name' => 'Moulvibazar', 'bn_name' => 'মৌলভীবাজার', 'division' => 'Sylhet', 'zone' => 'outside_dhaka', 'delivery_charge' => 130, 'thanas' => ['Moulvibazar Sadar', 'Sreemangal', 'Kulaura', 'Kamalganj']],
            ['name' => 'Habiganj', 'bn_name' => 'হবিগঞ্জ', 'division' => 'Sylhet', 'zone' => 'outside_dhaka', 'delivery_charge' => 130, 'thanas' => ['Habiganj Sadar', 'Nabiganj', 'Chunarughat', 'Madhabpur']],
            ['name' => 'Sunamganj', 'bn_name' => 'সুনামগঞ্জ', 'division' => 'Sylhet', 'zone' => 'outside_dhaka', 'delivery_charge' => 130, 'thanas' => ['Sunamganj Sadar', 'Chhatak', 'Jagannathpur', 'Tahirpur']],

            // Rangpur Division (8 Districts)
            ['name' => 'Rangpur', 'bn_name' => 'রংপুর', 'division' => 'Rangpur', 'zone' => 'outside_dhaka', 'delivery_charge' => 130, 'thanas' => ['Rangpur Sadar', 'Mithapukur', 'Pirganj', 'Badarganj', 'Kaunia']],
            ['name' => 'Dinajpur', 'bn_name' => 'দিনাজপুর', 'division' => 'Rangpur', 'zone' => 'outside_dhaka', 'delivery_charge' => 130, 'thanas' => ['Dinajpur Sadar', 'Birganj', 'Parbatipur', 'Phulbari']],
            ['name' => 'Kurigram', 'bn_name' => 'কুড়িগ্রাম', 'division' => 'Rangpur', 'zone' => 'outside_dhaka', 'delivery_charge' => 130, 'thanas' => ['Kurigram Sadar', 'Ulipur', 'Nageshwari', 'Bhurungamari']],
            ['name' => 'Gaibandha', 'bn_name' => 'গাইবান্ধা', 'division' => 'Rangpur', 'zone' => 'outside_dhaka', 'delivery_charge' => 130, 'thanas' => ['Gaibandha Sadar', 'Gobindaganj', 'Sundarganj', 'Palashbari']],
            ['name' => 'Lalmonirhat', 'bn_name' => 'লালমনিরহাট', 'division' => 'Rangpur', 'zone' => 'outside_dhaka', 'delivery_charge' => 130, 'thanas' => ['Lalmonirhat Sadar', 'Patgram', 'Hatibandha', 'Kaliganj']],
            ['name' => 'Nilphamari', 'bn_name' => 'নীলফামারী', 'division' => 'Rangpur', 'zone' => 'outside_dhaka', 'delivery_charge' => 130, 'thanas' => ['Nilphamari Sadar', 'Saidpur', 'Domar', 'Jaldhaka']],
            ['name' => 'Panchagarh', 'bn_name' => 'পঞ্চগড়', 'division' => 'Rangpur', 'zone' => 'outside_dhaka', 'delivery_charge' => 130, 'thanas' => ['Panchagarh Sadar', 'Tetulia', 'Boda', 'Debiganj']],
            ['name' => 'Thakurgaon', 'bn_name' => 'ঠাকুরগাঁও', 'division' => 'Rangpur', 'zone' => 'outside_dhaka', 'delivery_charge' => 130, 'thanas' => ['Thakurgaon Sadar', 'Pirganj', 'Ranisankail', 'Baliadangi']],

            // Mymensingh Division (4 Districts)
            ['name' => 'Mymensingh', 'bn_name' => 'ময়মনসিংহ', 'division' => 'Mymensingh', 'zone' => 'outside_dhaka', 'delivery_charge' => 130, 'thanas' => ['Mymensingh Sadar', 'Trishal', 'Bhaluka', 'Muktagachha', 'Gaffargaon']],
            ['name' => 'Jamalpur', 'bn_name' => 'জামালপুর', 'division' => 'Mymensingh', 'zone' => 'outside_dhaka', 'delivery_charge' => 130, 'thanas' => ['Jamalpur Sadar', 'Sarishabari', 'Melandaha', 'Islampur']],
            ['name' => 'Netrokona', 'bn_name' => 'নেত্রকোণা', 'division' => 'Mymensingh', 'zone' => 'outside_dhaka', 'delivery_charge' => 130, 'thanas' => ['Netrokona Sadar', 'Kendua', 'Mohanganj', 'Durgapur']],
            ['name' => 'Sherpur', 'bn_name' => 'শেরপুর', 'division' => 'Mymensingh', 'zone' => 'outside_dhaka', 'delivery_charge' => 130, 'thanas' => ['Sherpur Sadar', 'Nalitabari', 'Nakla', 'Sreebardi']],
        ];

        foreach ($districts as $index => $data) {
            $district = District::updateOrCreate(
                ['name' => $data['name']],
                [
                    'bn_name' => $data['bn_name'],
                    'division' => $data['division'],
                    'zone' => $data['zone'],
                    'delivery_charge' => $data['delivery_charge'],
                    'is_active' => true,
                    'sort_order' => $index + 1,
                ]
            );

            foreach ($data['thanas'] as $thanaData) {
                $name = is_array($thanaData) ? $thanaData['name'] : $thanaData;
                $bnName = is_array($thanaData) ? ($thanaData['bn_name'] ?? null) : null;
                $zoneOverride = is_array($thanaData) ? ($thanaData['zone_override'] ?? null) : null;
                $chargeOverride = is_array($thanaData) ? ($thanaData['delivery_charge_override'] ?? null) : null;

                Thana::updateOrCreate(
                    ['district_id' => $district->id, 'name' => $name],
                    [
                        'bn_name' => $bnName,
                        'zone_override' => $zoneOverride,
                        'delivery_charge_override' => $chargeOverride,
                        'is_active' => true,
                    ]
                );
            }
        }
    }
}
