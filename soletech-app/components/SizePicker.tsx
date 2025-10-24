import { TouchableOpacity, Text, StyleSheet, ScrollView } from "react-native"
import React from "react"

const SIZES = Array.from({ length: 35 }, (_, i) => (16 + i).toString())

type SizePickerProps = {
  selectedSizes: string[]
  onSizeChange: (sizes: string[]) => void
}

export default function SizePicker({ selectedSizes, onSizeChange }: SizePickerProps) {
  const toggleSize = (size: string) => {
    if (selectedSizes.includes(size)) {
      onSizeChange(selectedSizes.filter((s: string) => s !== size))
    } else {
      onSizeChange([...selectedSizes, size])
    }
  }

  return (
    <ScrollView horizontal showsHorizontalScrollIndicator={false} style={styles.container}>
      {SIZES.map((size) => (
        <TouchableOpacity
          key={size}
          style={[styles.sizeOption, selectedSizes.includes(size) && styles.selectedSize]}
          onPress={() => toggleSize(size)}
        >
          <Text style={[styles.sizeText, selectedSizes.includes(size) && styles.selectedSizeText]}>{size}</Text>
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
  sizeOption: {
    width: 50,
    height: 50,
    borderRadius: 8,
    borderWidth: 1,
    borderColor: "#ddd",
    backgroundColor: "#fff",
    justifyContent: "center",
    alignItems: "center",
  },
  selectedSize: {
    backgroundColor: "#D4A574",
    borderColor: "#D4A574",
  },
  sizeText: {
    fontSize: 14,
    fontWeight: "600",
    color: "#333",
  },
  selectedSizeText: {
    color: "#fff",
  },
})
