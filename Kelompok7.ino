#include <WiFi.h>
#include <WebServer.h>
#include <HTTPClient.h>

// ==========================================
// 1. KONFIGURASI WIFI & SERVER
// ==========================================
const char* ssid = "vivo 1915"; 
const char* password = "12345678"; 

// Catatan: Pastikan file PHP ini disesuaikan untuk menerima variabel baru (jarak & water)
const char* serverPath = "http://10.181.251.235/Kelompok_7/terima_data.php"; 

// ==========================================
// 2. DEKLARASI PIN SENSOR BARU
// ==========================================
#define PIN_TRIG  5
#define PIN_ECHO  18
#define PIN_WATER 35
#define PIN_SOIL  34

WebServer server(80);

unsigned long lastRealtime = 0;
unsigned long lastRiwayat = 0;

// Variabel Global
float jarak = 0;
int waterRaw = 0;
int waterPct = 0;
int soilRaw = 0;
int soilPct = 0;

// ==========================================
// FUNGSI WEB SERVER MINI ESP32
// ==========================================
void handleRoot() {
  String html = "<!DOCTYPE html><html lang='id'><head>";
  html += "<meta charset='UTF-8'><meta name='viewport' content='width=device-width, initial-scale=1.0'>";
  html += "<meta http-equiv='refresh' content='1'>"; 
  html += "<title>Monitor Node 2</title>";
  html += "<style>";
  html += "body { font-family: 'Segoe UI', Tahoma, sans-serif; background-color: #f8faf9; margin: 0; padding: 20px; color: #333; text-align: center; }";
  html += "h1 { color: #166534; font-size: 24px; margin-bottom: 20px; }";
  html += ".grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 15px; max-width: 600px; margin: 0 auto; }";
  html += ".card { background: white; padding: 20px; border-radius: 12px; box-shadow: 0 4px 6px rgba(0,0,0,0.05); border: 1px solid #e5e7eb; }";
  html += ".title { font-size: 14px; color: #6b7280; font-weight: 600; margin-bottom: 10px; }";
  html += ".value { font-size: 28px; font-weight: bold; color: #1f3e2b; margin-bottom: 5px; }";
  html += ".raw { font-size: 12px; color: #9ca3af; }";
  html += "</style></head><body>";
  
  html += "<h1>ESP32 Node 2 (Water & Soil)</h1>";
  html += "<div class='grid'>";
  
  // Card 1: Soil Moisture
  html += "<div class='card'><div class='title'>Kelembapan Tanah</div>";
  html += "<div class='value'>" + String(soilPct) + "%</div>";
  html += "<div class='raw'>Raw: " + String(soilRaw) + "</div></div>";

  // Card 2: Water Level
  html += "<div class='card'><div class='title'>Level Air</div>";
  html += "<div class='value'>" + String(waterPct) + "%</div>";
  html += "<div class='raw'>Raw: " + String(waterRaw) + "</div></div>";

  // Card 3: Ultrasonic
  html += "<div class='card'><div class='title'>Jarak Permukaan</div>";
  html += "<div class='value'>" + String(jarak, 1) + " cm</div>";
  html += "<div class='raw'>Sensor: HC-SR04</div></div>";

  html += "</div></body></html>";

  server.send(200, "text/html", html);
}

// ==========================================
// FUNGSI UPDATE SENSOR
// ==========================================
void bacaSensor() {
  // 1. BACA ULTRASONIC
  digitalWrite(PIN_TRIG, LOW);
  delayMicroseconds(2);
  digitalWrite(PIN_TRIG, HIGH);
  delayMicroseconds(10);
  digitalWrite(PIN_TRIG, LOW);
  
  long duration = pulseIn(PIN_ECHO, HIGH);
  jarak = duration * 0.034 / 2; // Menghitung jarak dalam cm

  // 2. BACA SOIL MOISTURE
  soilRaw = analogRead(PIN_SOIL);
  soilPct = map(soilRaw, 3200, 1500, 0, 100); 
  if(soilPct < 0) soilPct = 0; if(soilPct > 100) soilPct = 100;

  // 3. BACA WATER LEVEL
  waterRaw = analogRead(PIN_WATER);
  waterPct = map(waterRaw, 0, 4095, 0, 100); // Asumsi 4095 adalah batas max air di ESP32
  if(waterPct < 0) waterPct = 0; if(waterPct > 100) waterPct = 100;
}

// ==========================================
// FUNGSI KIRIM DATABASE (LARAGON/VPS)
// ==========================================
void kirimKeServer(String jenis) {
  if(WiFi.status() == WL_CONNECTED) {
    HTTPClient http;
    http.begin(serverPath);
    http.addHeader("Content-Type", "application/x-www-form-urlencoded");
    
    // PERHATIAN: Nama variabel (node, jarak, water, soil) ini harus sesuai dengan $_POST di PHP
    String httpRequestData = "node=NODE_TANGKI_2&jarak=" + String(jarak) + "&water=" + String(waterPct) + "&soil=" + String(soilPct) + "&jenis=" + jenis;
    
    int httpResponseCode = http.POST(httpRequestData);
    Serial.println("Kirim " + jenis + " | HTTP: " + String(httpResponseCode));
    http.end();
  } else {
    Serial.println("Error: WiFi terputus!");
  }
}

void setup() {
  Serial.begin(115200);
  
  // Setup Pin Ultrasonic
  pinMode(PIN_TRIG, OUTPUT);
  pinMode(PIN_ECHO, INPUT);
  
  Serial.println("\nMenyambungkan ke WiFi...");
  WiFi.mode(WIFI_STA); 
  WiFi.begin(ssid, password);
  
  while (WiFi.status() != WL_CONNECTED) {
    delay(500);
    Serial.print(".");
  }
  
  Serial.println("\n✅ WiFi Terhubung!");
  Serial.print("IP Node 2: ");
  Serial.println(WiFi.localIP());

  server.on("/", handleRoot);
  server.begin();
  
  bacaSensor(); 
}

void loop() {
  server.handleClient(); 
  unsigned long currentMillis = millis();

  // REALTIME (Tiap 1 detik)
  if (currentMillis - lastRealtime >= 1000) {
    bacaSensor(); 
    kirimKeServer("realtime");
    lastRealtime = currentMillis;
  }

  // RIWAYAT (Tiap 30 menit)
  if (currentMillis - lastRiwayat >= 1800000) {
    bacaSensor();
    kirimKeServer("riwayat");
    lastRiwayat = currentMillis;
  }
}