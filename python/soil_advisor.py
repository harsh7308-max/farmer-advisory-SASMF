import sys
import json

def analyze_soil(inputs):
    try:
        data = json.loads(inputs)
        ph = float(data.get("ph", 7.0))
        n = float(data.get("nitrogen", 0))
        p = float(data.get("phosphorus", 0))
        k = float(data.get("potassium", 0))
        om = float(data.get("organic_matter", 0))
        texture = data.get("texture", "loamy").lower()
        
        score = 100.0
        deficiencies = []
        excesses = []
        fertilizers = []
        amendments = []
        
        # pH
        if ph < 6.0:
            score -= (6.0 - ph) * 10
            deficiencies.append("Low pH (Acidic)")
            amendments.append({"amendment": "Agricultural Lime", "quantity": "500-1000 kg/acre", "purpose": "Raise pH", "timing": "Pre-planting"})
        elif ph > 7.5:
            score -= (ph - 7.5) * 10
            excesses.append("High pH (Alkaline)")
            amendments.append({"amendment": "Gypsum or Elemental Sulphur", "quantity": "200-500 kg/acre", "purpose": "Lower pH", "timing": "Pre-planting"})
            
        # Nitrogen
        if n < 200:
            score -= 15
            deficiencies.append("Nitrogen")
            fertilizers.append({"name": "Urea (46% N)", "quantity_per_acre": f"{(250-n)*0.4} kg", "timing": "Split doses", "method": "Broadcasting", "cost_estimate": "Medium"})
        elif n > 350:
            score -= 5
            excesses.append("Nitrogen")
            
        # Phosphorus
        if p < 20:
            score -= 10
            deficiencies.append("Phosphorus")
            fertilizers.append({"name": "Single Super Phosphate (SSP)", "quantity_per_acre": f"{(30-p)*2} kg", "timing": "Basal dose", "method": "Drilling", "cost_estimate": "Low"})
        elif p > 60:
            score -= 5
            excesses.append("Phosphorus")
            
        # Potassium
        if k < 150:
            score -= 10
            deficiencies.append("Potassium")
            fertilizers.append({"name": "Muriate of Potash (MOP)", "quantity_per_acre": f"{(200-k)*0.5} kg", "timing": "Basal/Split", "method": "Broadcasting", "cost_estimate": "Medium"})
        elif k > 350:
            score -= 5
            excesses.append("Potassium")
            
        # Organic Matter
        if om < 1.5:
            score -= 15
            deficiencies.append("Organic Matter")
            amendments.append({"amendment": "Farm Yard Manure (FYM)", "quantity": "2-4 tonnes/acre", "purpose": "Improve soil structure and carbon", "timing": "30 days before planting"})
        elif om < 2.5:
            score -= 5
            
        score = max(0, min(100, score))
        
        if score > 85: grade = "A"
        elif score > 70: grade = "B"
        elif score > 50: grade = "C"
        elif score > 35: grade = "D"
        else: grade = "F"
        
        dos = [
            "Test soil annually",
            "Apply fertilizers based on soil test reports",
            "Use organic manure regularly",
            "Practice crop rotation",
            "Maintain soil moisture",
            "Adopt integrated nutrient management",
            "Use bio-fertilizers",
            "Add green manure crops to rotation",
            "Follow split application of nitrogen",
            "Ensure proper drainage"
        ]
        
        donts = [
            "Overuse chemical fertilizers",
            "Burn crop residues",
            "Apply fertilizers near stem/roots directly",
            "Apply urea when field is flooded",
            "Ignore micronutrients",
            "Plough when soil is too wet",
            "Leave soil bare during rains",
            "Mix incompatible fertilizers",
            "Use raw/undecomposed manure",
            "Rely only on one type of fertilizer"
        ]
        
        return {
            "success": True,
            "health_score": round(score, 2),
            "grade": grade,
            "deficiencies": deficiencies,
            "excesses": excesses,
            "fertilizers": fertilizers,
            "amendments": amendments,
            "dos": dos,
            "donts": donts
        }
    except Exception as e:
        return {
            "success": False,
            "error": str(e)
        }

if __name__ == "__main__":
    if len(sys.argv) > 1:
        res = analyze_soil(sys.argv[1])
        print(json.dumps(res))
    else:
        print(json.dumps({"success": False, "error": "No input provided"}))
