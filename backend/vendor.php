<?php
namespace App;
date_default_timezone_set('Asia/Dhaka');
use PDO;
use PDOException;
class Vendor
{
    private $pdo;
    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }
    public function add($name, $createdBy){
        $create_date_time = date('Y-m-d H:i:s');
        $sql = "INSERT INTO vendors (name, is_active, created_by, create_date_time) VALUES (:name, '1', :created_by, :create_date_time)";
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindParam(':name', $name);
        $stmt->bindParam(':created_by', $createdBy);
        $stmt->bindParam(':create_date_time', $create_date_time);
        return $stmt->execute();
    }
    public function update($vendor_id, $name, $updated_by){
        $update_date_time = date('Y-m-d H:i:s');
        $sql = "UPDATE vendors SET name = :name, updated_by = :updated_by, update_date_time = :update_date_time WHERE id = :id AND is_active = '1'";
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindParam(':id', $vendor_id);
        $stmt->bindParam(':name', $name);
        $stmt->bindParam(':updated_by', $updated_by);
        $stmt->bindParam(':update_date_time', $update_date_time);
        return $stmt->execute();
    }
    public function deactivate($id, $updated_by){
        $update_date_time = date('Y-m-d H:i:s');
        $sql = "UPDATE vendors SET is_active = '0', updated_by = :updated_by, update_date_time = :update_date_time WHERE id = :id";
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindParam(':id', $id);
        $stmt->bindParam(':updated_by', $updated_by);
        $stmt->bindParam(':update_date_time', $update_date_time);
        try{
            $stmt->execute();
            $sql = "UPDATE vendor_items SET is_active = '0', updated_by = :updated_by, update_date_time = :update_date_time WHERE vendor_id = :id";
            $stmt = $this->pdo->prepare($sql);
            $stmt->bindParam(':id', $id);
            $stmt->bindParam(':updated_by', $updated_by);
            $stmt->bindParam(':update_date_time', $update_date_time);
            $stmt->execute();

            $sql = "UPDATE `seven_day_booking` SET is_active = '0', updated_by = :updated_by, update_date_time = :update_date_time WHERE vendor_id = :id";
            $stmt = $this->pdo->prepare($sql);
            $stmt->bindParam(':id', $id);
            $stmt->bindParam(':updated_by', $updated_by);
            $stmt->bindParam(':update_date_time', $update_date_time);
            $stmt->execute();

            return json_encode(['status' => 'success',  'message' => 'updated datetime: $update_date_time']);
        }
        catch(PDOException $e){
            return json_encode(['status' => 'error',  'message' => $e->getMessage()]);
        }
    }
    public function activate($id, $updated_by){
        $update_date_time = date('Y-m-d H:i:s');
        $sql = "UPDATE vendors SET is_active = '1', updated_by = :updated_by, update_date_time = :update_date_time WHERE id = :id";
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindParam(':id', $id);
        $stmt->bindParam(':updated_by', $updated_by);
        $stmt->bindParam(':update_date_time', $update_date_time);
        try{
            $stmt->execute();
            $sql = "UPDATE vendor_items SET is_active = '1', updated_by = :updated_by, update_date_time = :update_date_time WHERE vendor_id = :id";
            $stmt = $this->pdo->prepare($sql);
            $stmt->bindParam(':id', $id);
            $stmt->bindParam(':updated_by', $updated_by);
            $stmt->bindParam(':update_date_time', $update_date_time);
            $stmt->execute();

            $sql = "UPDATE `seven_day_booking` SET is_active = '1', updated_by = :updated_by, update_date_time = :update_date_time WHERE vendor_id = :id";
            $stmt = $this->pdo->prepare($sql);
            $stmt->bindParam(':id', $id);
            $stmt->bindParam(':updated_by', $updated_by);
            $stmt->bindParam(':update_date_time', $update_date_time);
            $stmt->execute();

            return json_encode(['status' => 'success',  'message' => 'updated datetime: $update_date_time']);
        }
        catch(PDOException $e){
            return json_encode(['status' => 'error',  'message' => $e->getMessage()]);
        }
    }
    public function vendor_list(){
        $sql = "SELECT id, name, is_active FROM vendors WHERE is_active = '1'";
        $stmt = $this->pdo->query($sql);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    public function vendor_all_list(){
        $sql = "SELECT * FROM vendors";
        $stmt = $this->pdo->query($sql);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    public function get_vendor($vendor_id){
        $sql = "SELECT * FROM vendors WHERE id = :vendor_id";
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindParam(':vendor_id', $vendor_id, PDO::PARAM_INT);
        $stmt->execute();
        $data = $stmt->fetch(PDO::FETCH_ASSOC);
        $company_name = $data['name'];
        $dd_data = file_get_contents("https://batcanteen.com/api/bat_pwa/vendor_info.php?vendor_name=". urlencode($company_name));
        if($dd_data){
            $dd_data2 = json_decode($dd_data, true);
            if($dd_data2){
                $data['vendor_dashboard_location'] = $dd_data2['location'];
            }
            else{
                $data['vendor_dashboard_location'] = '';
            }
        }
        else{
            $data['vendor_dashboard_location'] = '';
        }
        return $data;
    }
    public function vendor_mapping_by_day($day, $location){
        $sql = "SELECT 
            v.id AS vendor_id, 
            v.name AS vendor_name, 
            vi.id AS item_id, 
            vi.item_name, 
            vi.item_pic,
            vi.item_details,
            sdb.location AS location,
            sdb.day AS day
        FROM seven_day_booking sdb
        INNER JOIN vendor_items vi ON sdb.item_id = vi.id
        INNER JOIN vendors v ON v.id = sdb.vendor_id
        WHERE v.is_active = '1' AND vi.is_active = '1' AND sdb.is_active = '1'";
        if ($day) {
            $sql .= " AND sdb.day = :day";
        }
        if ($location) {
            $sql .= " AND sdb.location = :location";
        }
        $stmt = $this->pdo->prepare($sql);
        if ($day) {
            $stmt->bindParam(':day', $day);
        }
        if ($location) {
            $stmt->bindParam(':location', $location);
        }
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public function get_vendor_item_details($item_id, $vendor_id){
        $sql = "SELECT * FROM vendor_items WHERE item_id = :item_id AND vendor_id = :vendor_id AND is_active = '1'";
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindParam(':item_id', $item_id, PDO::PARAM_INT);
        $stmt->bindParam(':vendor_id', $vendor_id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    public function vendor_item_list_all(){
        $sql = "SELECT * FROM vendor_items WHERE is_active = '1'";
        $stmt = $this->pdo->query($sql);
        $det = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($det as &$d){
            $vendor_details = $this->get_vendor($d['vendor_id']);
            $d['vendor_name'] = $vendor_details['name'];
        }
        return $det;
    }
    public function item_vendor_day_update($booking_id, $vendor_id, $item_id, $day, $location, $updated_by){
        $sql = "SELECT COUNT(*) FROM vendor_items WHERE vendor_id = '$vendor_id' AND id = '$item_id' AND is_active = '1'";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute();
        $vendor_item_count = $stmt->fetchColumn();
        if($vendor_item_count > 0){
            $update_date_time = date('Y-m-d H:i:s');
            $sql = "UPDATE `seven_day_booking` SET vendor_id = :vendor_id, location = :location, item_id = :item_id, update_date_time = :update_date_time, updated_by = :updated_by 
            WHERE id = :booking_id AND day = :day";
            $stmt = $this->pdo->prepare($sql);
            $stmt->bindParam(':vendor_id', $vendor_id, PDO::PARAM_INT);
            $stmt->bindParam(':item_id', $item_id, PDO::PARAM_INT);
            $stmt->bindParam(':booking_id', $booking_id, PDO::PARAM_INT);
            $stmt->bindParam(':day', $day, PDO::PARAM_STR);
            $stmt->bindParam(':location', $location, PDO::PARAM_STR);
            $stmt->bindParam(':updated_by', $updated_by, PDO::PARAM_STR);
            $stmt->bindParam(':update_date_time', $update_date_time, PDO::PARAM_STR);
            try{
                $stmt->execute();
                return json_encode(['status' => 'success',  'message' => 'updated datetime: $update_date_time']);
            }
            catch(PDOException $e){
                return json_encode(['status' => 'error',  'message' => $e->getMessage()]);
            }
        }
        else{
            return json_encode(['status' => 'error', 'message' => 'item does not exist for this vendor']);
        }
    }
    public function item_vendor_day_deactive($booking_id, $vendor_id, $item_id, $day, $updated_by){
        $sql = "SELECT COUNT(*) FROM vendor_items WHERE vendor_id = '$vendor_id' AND id = '$item_id' AND is_active = '1'";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute();
        $vendor_item_count = $stmt->fetchColumn();
        if($vendor_item_count > 0){
            $update_date_time = date('Y-m-d H:i:s');
            $sql = "UPDATE `seven_day_booking` SET is_active = '0', update_date_time = :update_date_time, updated_by = :updated_by 
            WHERE id = :booking_id AND day = :day";
            $stmt = $this->pdo->prepare($sql);
            $stmt->bindParam(':booking_id', $booking_id, PDO::PARAM_INT);
            $stmt->bindParam(':day', $day, PDO::PARAM_STR);
            $stmt->bindParam(':updated_by', $updated_by, PDO::PARAM_STR);
            $stmt->bindParam(':update_date_time', $update_date_time, PDO::PARAM_STR);
            try{
                $stmt->execute();
                return json_encode(['status' => 'success',  'message' => 'updated datetime: $update_date_time']);
            }
            catch(PDOException $e){
                return json_encode(['status' => 'error',  'message' => $e->getMessage()]);
            }
        }
        else{
            return json_encode(['status' => 'error', 'message' => 'item does not exist for this vendor']);
        }
    }
    public function item_vendor_day_create($vendor_id, $item_id, $day, $location, $created_by){
        $sql = "SELECT COUNT(*) FROM vendor_items WHERE id = '$item_id' AND is_active = '1'";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute();
        $vendor_item_count = $stmt->fetchColumn();
        $is_active = '1';
        if($vendor_item_count > 0){

            $sql = "SELECT COUNT(*) FROM seven_day_booking WHERE vendor_id = '$vendor_id' AND item_id = '$item_id' AND day = '$day' AND location = '$location' AND is_active = '1'";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute();            
            $booking_count = $stmt->fetchColumn();
            if($booking_count > 0){
                return json_encode(['status' => 'error', 'message' => 'item already booked for this day']);
            }
            else{
                $update_date_time = date('Y-m-d H:i:s');
                $sql = "INSERT INTO `seven_day_booking`(vendor_id, item_id, day, location, is_active, added_by, add_date_time)
                VALUES (:vendor_id, :item_id, :day, :location, :is_active, :created_by, :create_date_time)";
                $stmt = $this->pdo->prepare($sql);
                $stmt->bindParam(':vendor_id', $vendor_id, PDO::PARAM_INT);
                $stmt->bindParam(':item_id', $item_id, PDO::PARAM_INT);
                $stmt->bindParam(':day', $day, PDO::PARAM_STR);
                $stmt->bindParam(':location', $location, PDO::PARAM_STR);
                $stmt->bindParam(':is_active', $is_active, PDO::PARAM_STR);
                $stmt->bindParam(':created_by', $created_by, PDO::PARAM_STR);
                $stmt->bindParam(':create_date_time', $update_date_time, PDO::PARAM_STR);
                try{
                    $stmt->execute();
                    return json_encode(['status' => 'success',  'message' => 'create datetime: $update_date_time']);
                }
                catch(PDOException $e){
                    return json_encode(['status' => 'error',  'message' => $e->getMessage()]);
                }
            }
        }
        else{
            return json_encode(['status' => 'error', 'message' => 'item does not exist for this vendor']);
        }
    }
    public function vendor_item_add($vendor_id, $item_name, $itemDetails, $itemPrice, $itemPic, $createdBy)
    {
        $sql = "INSERT INTO vendor_items (vendor_id, item_name, item_details, item_price, item_pic, is_active, created_by, create_date_time) 
                VALUES (:vendor_id, :item_name, :item_details, :item_price, :item_pic, '1', :created_by, NOW())";
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindParam(':vendor_id', $vendor_id);
        $stmt->bindParam(':item_name', $item_name);
        $stmt->bindParam(':item_details', $itemDetails);
        $stmt->bindParam(':item_price', $itemPrice);
        $stmt->bindParam(':item_pic', $itemPic);
        $stmt->bindParam(':created_by', $createdBy);
        return $stmt->execute();
    }
    public function vendor_item_update_details($item_id, $item_name, $item_details, $item_price, $item_pic, $updated_by){
        $update_date_time = date('Y-m-d H:i:s');
        $sql = "UPDATE vendor_items SET item_name = :item_name, 
        item_details = :item_details, item_price = :item_price, 
        item_pic = :item_pic, updated_by = :updated_by, update_date_time = :update_date_time 
        WHERE id = :item_id AND is_active = '1'";
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindParam(':item_id', $item_id);
        $stmt->bindParam(':item_name', $item_name);
        $stmt->bindParam(':item_details', $item_details);
        $stmt->bindParam(':item_price', $item_price);
        $stmt->bindParam(':item_pic', $item_pic);
        $stmt->bindParam(':updated_by', $updated_by);
        $stmt->bindParam(':update_date_time', $update_date_time);
        return $stmt->execute();
    }

    public function vendor_item_list_all_new($location = null){
        $sql = "SELECT * FROM vendor_items WHERE is_active = '1'";
        if ($location) {
            $sql .= " AND location = :location";
        }
        $stmt = $this->pdo->prepare($sql);
        if ($location) {
            $stmt->bindParam(':location', $location);
        }
        $stmt->execute();
        $det = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($det as &$d){
            $vendor_details = $this->get_vendor($d['vendor_id']);
            $d['vendor_name'] = $vendor_details['name'];
            $d['vendor_dashboard_location'] = $vendor_details['vendor_dashboard_location'];
        }
        return $det;
    }


}