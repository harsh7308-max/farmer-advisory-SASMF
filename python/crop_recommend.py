import sys
import json
import math

def get_crop_data():
    return {
        "wheat": {
            "N": [50, 120], "P": [30, 60], "K": [35, 60], "temp": [15, 25], "hum": [50, 75], "ph": [6.0, 7.5], "rain": [75, 150],
            "emoji": "🌾", "desc": "Wheat is a major staple cereal crop requiring moderate temperature and well-drained loamy soil.", "season": "Rabi", "duration": "120-140",
            "practices": {
                "calendar": [
                    {"phase": "Land Preparation", "timeline": "Oct 15 - Oct 31", "desc": "Plough 2-3 times to fine tilth, mix FYM 10t/ha."},
                    {"phase": "Sowing & Basal Dose", "timeline": "Nov 01 - Nov 15", "desc": "Sow seeds 4-5cm deep, applying full P, K and half N."},
                    {"phase": "Crown Root / 1st Irrigation", "timeline": "20-25 days after sowing", "desc": "Critical stage! Apply 1st top dressing of Nitrogen."},
                    {"phase": "Harvesting", "timeline": "Mar 25 - Apr 15", "desc": "Harvest when grains turn golden and moisture drops below 14%."}
                ],
                "fertilizers": [
                    {"stage": "Basal Dose (Sowing)", "detail": "60kg Urea, 125kg Single Super Phosphate, 40kg MOP per acre"},
                    {"stage": "1st Top Dressing (CRI)", "detail": "35kg Urea per acre at 21-25 DAS"},
                    {"stage": "2nd Top Dressing (Tillering)", "detail": "35kg Urea per acre at 40-45 DAS"}
                ],
                "yield_est": "18 - 24 Quintals / Acre",
                "profit_est": "₹35,000 - ₹50,000 / Acre",
                "water_req": "350 - 500 mm (4-6 Irrigations)"
            }
        },
        "rice": {
            "N": [60, 100], "P": [35, 60], "K": [35, 45], "temp": [20, 27], "hum": [80, 85], "ph": [5, 7.5], "rain": [150, 300],
            "emoji": "🍚", "desc": "Rice is a staple food crop requiring high water availability and warm humid conditions.", "season": "Kharif", "duration": "120-150",
            "practices": {
                "calendar": [
                    {"phase": "Nursery Preparation", "timeline": "May 25 - Jun 10", "desc": "Prepare raised nursery beds and sow treated seeds."},
                    {"phase": "Puddling & Transplanting", "timeline": "Jun 20 - Jul 10", "desc": "Transplant 21-day seedlings in puddled field."},
                    {"phase": "Panicle Initiation", "timeline": "50-60 days after transplanting", "desc": "Maintain 5cm standing water, apply final nitrogen split."},
                    {"phase": "Harvesting", "timeline": "Oct 15 - Nov 10", "desc": "Drain water 10 days before harvest, cut when 80% grains are yellow."}
                ],
                "fertilizers": [
                    {"stage": "Basal Dose (Transplanting)", "detail": "30kg Urea, 100kg SSP, 30kg MOP + 10kg Zinc Sulphate per acre"},
                    {"stage": "Tillering Stage", "detail": "35kg Urea per acre at 20-25 DAT"},
                    {"stage": "Panicle Initiation", "detail": "25kg Urea per acre at 45-50 DAT"}
                ],
                "yield_est": "20 - 28 Quintals / Acre",
                "profit_est": "₹40,000 - ₹60,000 / Acre",
                "water_req": "1200 - 1500 mm (Continuous submergence)"
            }
        },
        "maize": {
            "N": [60, 100], "P": [35, 60], "K": [15, 25], "temp": [18, 27], "hum": [50, 75], "ph": [5.5, 7.5], "rain": [60, 110],
            "emoji": "🌽", "desc": "Maize is a versatile crop grown for grain and fodder in diverse agro-climatic conditions.", "season": "Kharif/Rabi", "duration": "90-110",
            "practices": {
                "calendar": [
                    {"phase": "Sowing", "timeline": "Jun 15 - Jul 05", "desc": "Maintain 60cm x 20cm spacing, dibble seeds at 4-5cm depth."},
                    {"phase": "Knee-High Stage", "timeline": "30-35 days after sowing", "desc": "Weed thoroughly, earth up lines, and top dress nitrogen."},
                    {"phase": "Tasseling & Silking", "timeline": "55-65 days after sowing", "desc": "Critical moisture stage; ensure adequate irrigation."},
                    {"phase": "Cob Harvest", "timeline": "Sep 20 - Oct 15", "desc": "Harvest when husk leaves turn yellow-brown."}
                ],
                "fertilizers": [
                    {"stage": "Basal Dose", "detail": "30kg Urea, 125kg SSP, 25kg MOP per acre"},
                    {"stage": "Knee-High Stage", "detail": "40kg Urea per acre"},
                    {"stage": "Tasseling Stage", "detail": "25kg Urea per acre"}
                ],
                "yield_est": "22 - 30 Quintals / Acre",
                "profit_est": "₹30,000 - ₹45,000 / Acre",
                "water_req": "500 - 650 mm (5-6 Irrigations)"
            }
        },
        "chickpea": {
            "N": [20, 55], "P": [35, 60], "K": [15, 25], "temp": [15, 20], "hum": [15, 25], "ph": [5.5, 8.5], "rain": [60, 90],
            "emoji": "🥜", "desc": "Chickpea is a major pulse crop that enriches soil through atmospheric nitrogen fixation.", "season": "Rabi", "duration": "130-150",
            "practices": {
                "calendar": [
                    {"phase": "Sowing", "timeline": "Oct 20 - Nov 15", "desc": "Treat seeds with Rhizobium culture; sow in lines at 30cm spacing."},
                    {"phase": "Nipping Stage", "timeline": "30-40 days after sowing", "desc": "Pluck apical buds to promote lateral branching and pod yield."},
                    {"phase": "Pod Formation", "timeline": "75-90 days after sowing", "desc": "Monitor for pod borer pest; apply protective spray if needed."},
                    {"phase": "Harvesting", "timeline": "Mar 10 - Mar 30", "desc": "Harvest when plants dry up and leaves shed completely."}
                ],
                "fertilizers": [
                    {"stage": "Basal Dose (Sowing)", "detail": "20kg Urea, 100kg SSP per acre (Inoculate with Rhizobium & PSB)"},
                    {"stage": "Foliar Spray", "detail": "2% Urea spray at flowering stage for enhanced pod filling"}
                ],
                "yield_est": "8 - 12 Quintals / Acre",
                "profit_est": "₹32,000 - ₹48,000 / Acre",
                "water_req": "250 - 350 mm (1-2 Irrigations)"
            }
        },
        "mustard": {
            "N": [40, 90], "P": [20, 50], "K": [20, 40], "temp": [10, 25], "hum": [40, 70], "ph": [6.0, 7.5], "rain": [40, 100],
            "emoji": "🌻", "desc": "Mustard is an important oilseed crop with high market demand and low irrigation needs.", "season": "Rabi", "duration": "110-130",
            "practices": {
                "calendar": [
                    {"phase": "Sowing", "timeline": "Oct 01 - Oct 25", "desc": "Sow at 30cm row spacing, line sowing with seed rate of 1.5-2kg/acre."},
                    {"phase": "Thinning & 1st Irrigation", "timeline": "20-25 days after sowing", "desc": "Thin plants to maintain 10cm plant-to-plant distance."},
                    {"phase": "Flowering & Podding", "timeline": "50-60 days after sowing", "desc": "Irrigate at flowering stage; inspect for aphid infestation."},
                    {"phase": "Harvesting", "timeline": "Feb 20 - Mar 15", "desc": "Harvest when 75% pods turn straw yellow to avoid shattering."}
                ],
                "fertilizers": [
                    {"stage": "Basal Dose", "detail": "30kg Urea, 75kg SSP, 15kg MOP + 10kg Sulphur per acre"},
                    {"stage": "Top Dressing", "detail": "25kg Urea per acre after 1st irrigation"}
                ],
                "yield_est": "7 - 10 Quintals / Acre",
                "profit_est": "₹35,000 - ₹52,000 / Acre",
                "water_req": "200 - 300 mm (2-3 Irrigations)"
            }
        },
        "cotton": {
            "N": [100, 140], "P": [35, 60], "K": [15, 25], "temp": [20, 30], "hum": [75, 85], "ph": [5.8, 8.0], "rain": [60, 110],
            "emoji": "☁️", "desc": "Cotton is a primary commercial fiber crop requiring a long warm frost-free season.", "season": "Kharif", "duration": "150-180",
            "practices": {
                "calendar": [
                    {"phase": "Dibbling / Sowing", "timeline": "May 15 - Jun 15", "desc": "Dibble seeds at 90cm x 60cm spacing in ridge and furrow system."},
                    {"phase": "Square Formation", "timeline": "45-50 days after sowing", "desc": "Apply 1st top dressing, monitor for sucking pests."},
                    {"phase": "Boll Development", "timeline": "90-110 days after sowing", "desc": "Maintain optimum soil moisture; spray micronutrients."},
                    {"phase": "Picking", "timeline": "Oct 15 - Dec 30", "desc": "Pick fully burst bolls in 3-4 clean pickings."}
                ],
                "fertilizers": [
                    {"stage": "Basal Dose", "detail": "25kg Urea, 125kg SSP, 25kg MOP per acre"},
                    {"stage": "Square Stage", "detail": "35kg Urea per acre at 45 DAS"},
                    {"stage": "Boll Formation", "detail": "25kg Urea + 10kg MOP per acre at 75 DAS"}
                ],
                "yield_est": "10 - 15 Quintals / Acre",
                "profit_est": "₹45,000 - ₹70,000 / Acre",
                "water_req": "650 - 900 mm (5-7 Irrigations)"
            }
        },
        "banana": {
            "N": [80, 120], "P": [70, 95], "K": [45, 55], "temp": [25, 30], "hum": [75, 85], "ph": [5.5, 7.5], "rain": [90, 120],
            "emoji": "🍌", "desc": "Banana is a high-value fruit crop requiring heavy nutrient feeding and continuous moisture.", "season": "Perennial", "duration": "300-365",
            "practices": {
                "calendar": [
                    {"phase": "Planting Sucker/TC", "timeline": "Jun - Aug", "desc": "Plant tissue culture plantlets in 1.8m x 1.8m pits filled with FYM."},
                    {"phase": "Vegetative Growth", "timeline": "2nd - 6th Month", "desc": "Apply monthly split doses of N & K; remove side suckers."},
                    {"phase": "Bunch Emergence", "timeline": "7th - 8th Month", "desc": "Propping with bamboo poles; cover bunch with perforated bags."},
                    {"phase": "Harvesting", "timeline": "11th - 13th Month", "desc": "Harvest bunches when fingers turn plumpy & dark green to light green."}
                ],
                "fertilizers": [
                    {"stage": "Monthly Split (2-6 Months)", "detail": "40g Urea + 50g MOP per plant every 30 days"},
                    {"stage": "Bunch Stage (7-8 Months)", "detail": "50g MOP + 10g Sulphur per plant"}
                ],
                "yield_est": "30 - 40 Tons / Acre",
                "profit_est": "₹1,20,000 - ₹2,00,000 / Acre",
                "water_req": "1800 - 2200 mm (Drip fertigation recommended)"
            }
        },
        "sugarcane": {
            "N": [100, 150], "P": [50, 80], "K": [40, 80], "temp": [20, 35], "hum": [60, 85], "ph": [6.0, 7.8], "rain": [100, 200],
            "emoji": "🎋", "desc": "Sugarcane is a long-duration commercial cash crop with high biomass and sugar content.", "season": "Perennial", "duration": "330-365",
            "practices": {
                "calendar": [
                    {"phase": "Furrow Planting", "timeline": "Oct - Feb", "desc": "Plant 3-budded setts in furrows at 90cm row distance."},
                    {"phase": "Formative Stage", "timeline": "60-120 days after planting", "desc": "Light earthing up, weed control, regular irrigation every 10 days."},
                    {"phase": "Grand Growth Stage", "timeline": "120-270 days", "desc": "Heavy earthing up and trash mulching to retain moisture."},
                    {"phase": "Harvesting", "timeline": "11 - 12 Months", "desc": "Harvest close to ground level when brix reading reaches 18-20%."}
                ],
                "fertilizers": [
                    {"stage": "Basal Dose", "detail": "40kg Urea, 150kg SSP, 30kg MOP per acre at planting"},
                    {"stage": "Formative Top Dressing", "detail": "60kg Urea at 45 days + 60kg Urea at 90 days"},
                    {"stage": "Final Earthing Up", "detail": "40kg Urea + 30kg MOP at 120 days"}
                ],
                "yield_est": "35 - 50 Tons / Acre",
                "profit_est": "₹80,000 - ₹1,30,000 / Acre",
                "water_req": "1500 - 2000 mm (15-20 Irrigations)"
            }
        },
        "mungbean": {
            "N": [10, 35], "P": [35, 60], "K": [15, 25], "temp": [25, 35], "hum": [70, 90], "ph": [6.5, 7.5], "rain": [30, 60],
            "emoji": "🌱", "desc": "Mungbean is a quick 60-day pulse crop ideal for catch crop and soil enrichment.", "season": "Kharif/Zaid", "duration": "60-70",
            "practices": {
                "calendar": [
                    {"phase": "Sowing", "timeline": "Mar 15 - Apr 10 (Zaid) / Jul (Kharif)", "desc": "Sow at 30cm row spacing; treat seed with Rhizobium."},
                    {"phase": "Flowering", "timeline": "30-35 days after sowing", "desc": "Spray 2% DAP or NPK 19:19:19 for prolific podding."},
                    {"phase": "Harvesting", "timeline": "60-65 days after sowing", "desc": "Pick ripe black pods in 2 hand pickings."}
                ],
                "fertilizers": [
                    {"stage": "Basal Dose", "detail": "15kg Urea, 75kg SSP per acre"},
                    {"stage": "Foliar Spray", "detail": "2% DAP spray at 30 & 40 DAS"}
                ],
                "yield_est": "4 - 6 Quintals / Acre",
                "profit_est": "₹20,000 - ₹32,000 / Acre",
                "water_req": "200 - 300 mm (2 Irrigations)"
            }
        },
        "potato": {
            "N": [70, 120], "P": [50, 90], "K": [60, 120], "temp": [15, 22], "hum": [60, 80], "ph": [5.0, 6.5], "rain": [40, 80],
            "emoji": "🥔", "desc": "Potato is a nutrient-dense tuber crop thriving in well-drained friable sandy loam soils.", "season": "Rabi", "duration": "90-110",
            "practices": {
                "calendar": [
                    {"phase": "Tubers Planting", "timeline": "Oct 15 - Nov 05", "desc": "Plant well-sprouted seed tubers on ridges at 50cm x 20cm spacing."},
                    {"phase": "Earthing Up & 1st Dressing", "timeline": "25-30 days after planting", "desc": "Earth up ridges to cover developing tubers from sunlight."},
                    {"phase": "Haulm Cutting / Harvesting", "timeline": "Feb 05 - Feb 25", "desc": "Cut top haulms 10 days prior to digging to harden tuber skin."}
                ],
                "fertilizers": [
                    {"stage": "Basal Dose", "detail": "40kg Urea, 150kg SSP, 60kg MOP per acre"},
                    {"stage": "Earthing Up", "detail": "40kg Urea per acre at 30 DAP"}
                ],
                "yield_est": "100 - 140 Quintals / Acre",
                "profit_est": "₹60,000 - ₹1,10,000 / Acre",
                "water_req": "400 - 500 mm (5-7 Irrigations)"
            }
        },
        "watermelon": {
            "N": [80, 120], "P": [5, 30], "K": [45, 55], "temp": [20, 30], "hum": [80, 90], "ph": [6, 7], "rain": [40, 60],
            "emoji": "🍉", "desc": "Watermelon is a high return summer melon crop thriving in warm dry sunny weather.", "season": "Zaid", "duration": "90-100",
            "practices": {
                "calendar": [
                    {"phase": "Sowing in Basins", "timeline": "Jan 15 - Feb 28", "desc": "Sow 3-4 seeds per pit at 2m x 1.5m spacing."},
                    {"phase": "Vine Growth & Flowering", "timeline": "35-45 days after sowing", "desc": "Pinch main runner tip to encourage lateral fruiting branches."},
                    {"phase": "Harvesting", "timeline": "Apr 20 - May 25", "desc": "Harvest when dull thumping sound is heard and tendril dries."}
                ],
                "fertilizers": [
                    {"stage": "Basal Pit Mix", "detail": "25kg Urea, 60kg SSP, 30kg MOP per acre"},
                    {"stage": "Vine Extension", "detail": "25kg Urea per acre at 30 DAS"}
                ],
                "yield_est": "15 - 22 Tons / Acre",
                "profit_est": "₹50,000 - ₹90,000 / Acre",
                "water_req": "350 - 450 mm (Frequent light irrigation)"
            }
        }
    }

def calculate_score(val, ideal_range):
    min_val, max_val = ideal_range
    if min_val <= val <= max_val:
        return 1.0
    
    range_span = max_val - min_val if max_val != min_val else 1.0
    
    if val < min_val:
        dist = min_val - val
    else:
        dist = val - max_val
        
    score = 1.0 - (dist / range_span)
    return max(0.0, score)

def recommend(inputs):
    try:
        data = json.loads(inputs)
        n = float(data.get("nitrogen", 70))
        p = float(data.get("phosphorus", 50))
        k = float(data.get("potassium", 45))
        temp = float(data.get("temperature", 25))
        hum = float(data.get("humidity", 60))
        ph = float(data.get("ph", 6.5))
        rain = float(data.get("rainfall", 100))
        season_req = data.get("season", "").strip()
        
        crops = get_crop_data()
        results = []
        
        for crop_name, props in crops.items():
            s_n = calculate_score(n, props["N"])
            s_p = calculate_score(p, props["P"])
            s_k = calculate_score(k, props["K"])
            s_t = calculate_score(temp, props["temp"])
            s_h = calculate_score(hum, props["hum"])
            s_ph = calculate_score(ph, props["ph"])
            s_r = calculate_score(rain, props["rain"])
            
            # Base environmental score
            base_score = (s_n * 0.15) + (s_p * 0.15) + (s_k * 0.15) + (s_t * 0.20) + (s_h * 0.10) + (s_ph * 0.10) + (s_r * 0.15)
            
            # Season boost/penalty
            season_bonus = 0.0
            if season_req:
                crop_season = props.get("season", "")
                if season_req.lower() in crop_season.lower() or "perennial" in crop_season.lower():
                    season_bonus = 0.05
                else:
                    season_bonus = -0.08

            final_score = min(0.99, max(0.40, base_score + season_bonus))
            
            results.append({
                "name": crop_name.capitalize(),
                "confidence": round(final_score * 100, 1),
                "emoji": props["emoji"],
                "description": props["desc"],
                "planting_season": props["season"],
                "duration_days": props["duration"],
                "practices": props.get("practices", {})
            })
            
        results.sort(key=lambda x: x["confidence"], reverse=True)
        
        return {
            "success": True,
            "crops": results[:3]
        }
        
    except Exception as e:
        return {
            "success": False,
            "error": str(e)
        }

if __name__ == "__main__":
    raw_in = ""
    if len(sys.argv) > 1 and sys.argv[1].strip():
        raw_in = sys.argv[1]
    else:
        try:
            raw_in = sys.stdin.read().strip()
        except Exception:
            pass
            
    if raw_in:
        res = recommend(raw_in)
        print(json.dumps(res))
    else:
        print(json.dumps({"success": False, "error": "No input provided"}))

