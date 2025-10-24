import { View, TouchableOpacity, StyleSheet, ScrollView } from "react-native"

const COLORS = [
  { hex: "#000000", name: "Black" },
  { hex: "#DCDCDC", name: "Grey" },
  { hex: "#FFFFFF", name: "White" },
  { hex: "#10B981", name: "Green" },
  { hex: "#f1e421ff", name: "Yellow" },
  { hex: "#ee9b1eff", name: "Orange" },
  { hex: "#c4b388", name: "Khaki" },
  { hex: "#EBCB90", name: "Beige" },
  { hex: "#654320", name: "Brown" },
  { hex: "#592309", name: "Mahogany" },
  { hex: "#8B5CF6", name: "Purple" },
  { hex: "#EC4899", name: "Pink" },
  { hex: "#3B82F6", name: "Blue" },
  { hex: "#123458", name: "Navy" },
  { hex: "#E62727", name: "Red" },
  { hex: "#660B05", name: "Maroon" },
]

interface ColorPickerProps {
  selectedColors: string[]; // array of color NAMES (e.g. ["Red", "Blue"])
  onColorChange: (colors: string[]) => void;
}

export default function ColorPicker({ selectedColors, onColorChange }: ColorPickerProps) {
  const toggleColor = (name: string) => {
    if (selectedColors.includes(name)) {
      onColorChange(selectedColors.filter((c) => c !== name));
    } else {
      onColorChange([...selectedColors, name]);
    }
  };

  return (
    <ScrollView horizontal showsHorizontalScrollIndicator={false} style={styles.container}>
      {COLORS.map((color) => (
        <TouchableOpacity
          key={color.hex}
          style={[
            styles.colorOption,
            {
              backgroundColor: color.hex,
              borderColor: color.hex === "#FFFFFF" ? "#ccc" : "transparent",
            },
            selectedColors.includes(color.name) && styles.selectedColor,
          ]}
          onPress={() => toggleColor(color.name)} // ✅ use name instead of hex
        >
          {selectedColors.includes(color.name) && (
            <View style={styles.checkmark}>
              <View style={styles.checkmarkInner} />
            </View>
          )}
        </TouchableOpacity>
      ))}
    </ScrollView>
  )
}

const styles = StyleSheet.create({
  container: {
    flexDirection: "row",
    gap: 8,
  },
  colorOption: {
    width: 50,
    height: 50,
    borderRadius: 25,
    borderWidth: 2,
    borderColor: "transparent",
    justifyContent: "center",
    alignItems: "center",
  },
  selectedColor: {
    borderWidth: 3,
    borderColor: "#333",
  },
  checkmark: {
    width: 20,
    height: 20,
    borderRadius: 10,
    backgroundColor: "rgba(0,0,0,0.3)",
    justifyContent: "center",
    alignItems: "center",
  },
  checkmarkInner: {
    width: 8,
    height: 8,
    borderRadius: 4,
    backgroundColor: "#fff",
  },
})
