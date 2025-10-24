"use client"

import { useState } from "react"
import {
  Modal,
  View,
  Text,
  TouchableOpacity,
  StyleSheet,
  ScrollView,
  TextInput,
  SafeAreaView,
  Image,
} from "react-native"
import * as ImagePicker from "expo-image-picker"
import { Ionicons } from "@expo/vector-icons"
import ColorPicker from "./ColorPicker"
import SizePicker from "./SizePicker"
import { useItemStore } from "../utils/itemStore"

const CATEGORIES = ["Men", "Women", "Kids", "Unisex"]
const SHOE_TYPES = ["Sandals", "Sneakers", "Loafers", "Slip-ons", "Boots"]

export default function AddItemModal({
  visible,
  onClose,
}: {
  visible: boolean
  onClose: () => void
}) {
  const { addItem } = useItemStore()

  const [formData, setFormData] = useState({
    name: "",
    description: "",
    material: "",
    category: "",
    type: "",
    price: "",
    stock: "",
    sale: "",
  })

  const [selectedColors, setSelectedColors] = useState<string[]>([])
  const [selectedSizes, setSelectedSizes] = useState<string[]>([])
  const [tiers, setTiers] = useState<{ min: string; max: string; discount: string }[]>([
    { min: "", max: "", discount: "" },
  ])
  const [images, setImages] = useState<string[]>([])

  const pickImages = async () => {
    const result = await ImagePicker.launchImageLibraryAsync({
      mediaTypes: ImagePicker.MediaTypeOptions.Images,
      allowsMultipleSelection: true,
      allowsEditing: false,
      quality: 0.8,
    })

    if (!result.canceled && result.assets && result.assets.length > 0) {
      const selectedUris = result.assets.map((asset) => asset.uri)
      setImages((prev) => [...prev, ...selectedUris])
    }
  }

  const removeImage = (index: number) => {
    const updated = images.filter((_, i) => i !== index)
    setImages(updated)
  }

  const addTier = () => setTiers([...tiers, { min: "", max: "", discount: "" }])
  const removeTier = (index: number) => {
    const newTiers = tiers.filter((_, i) => i !== index)
    setTiers(newTiers.length ? newTiers : [{ min: "", max: "", discount: "" }])
  }

  const handleAddItem = async () => {
    if (!formData.name || !formData.category || !formData.type || !formData.price) {
      alert("Please fill in all required fields")
      return
    }
    if (selectedColors.length === 0 || selectedSizes.length === 0) {
      alert("Please select at least one color and size")
      return
    }

    await addItem({
      ...formData,
      price: Number(formData.price),
      stock: Number(formData.stock) || 0,
      sale: Number(formData.sale) || 0,
      colors: selectedColors,
      sizes: selectedSizes,
      images,
      wholesale_tiers: tiers.map((t) => ({
        min_quantity: Number(t.min),
        max_quantity: Number(t.max),
        wholesale_discount: Number(t.discount),
      })) as any,
    })

    resetForm()
    onClose()
  }

  const resetForm = () => {
    setFormData({
      name: "",
      description: "",
      material: "",
      category: "",
      type: "",
      price: "",
      stock: "",
      sale: "",
    })
    setSelectedColors([])
    setSelectedSizes([])
    setImages([])
    setTiers([{ min: "", max: "", discount: "" }])
  }

  return (
    <Modal visible={visible} animationType="slide" onRequestClose={onClose}>
      <SafeAreaView style={styles.container}>
        <View style={styles.header}>
          <Text style={styles.headerTitle}>Add New Item</Text>
          <TouchableOpacity onPress={onClose}>
            <Ionicons name="close" size={24} color="#333" />
          </TouchableOpacity>
        </View>

        <ScrollView style={styles.form} showsVerticalScrollIndicator={false}>
          {/* Item Name */}
          <View style={styles.formGroup}>
            <Text style={styles.label}>Item Name *</Text>
            <TextInput
              style={styles.input}
              placeholder="Enter item name"
              value={formData.name}
              onChangeText={(text) => setFormData({ ...formData, name: text })}
            />
          </View>

          {/* Description */}
          <View style={styles.formGroup}>
            <Text style={styles.label}>Description</Text>
            <TextInput
              style={[styles.input, styles.textArea]}
              placeholder="Description of the item..."
              value={formData.description}
              onChangeText={(text) => setFormData({ ...formData, description: text })}
              multiline
              numberOfLines={3}
            />
          </View>

          {/* Material */}
          <View style={styles.formGroup}>
            <Text style={styles.label}>Materials</Text>
            <TextInput
              style={styles.input}
              placeholder="Materials used in the item..."
              value={formData.material}
              onChangeText={(text) => setFormData({ ...formData, material: text })}
            />
          </View>

          {/* Category & Type */}
          <View style={styles.row}>
            <View style={[styles.formGroup, styles.halfWidth]}>
              <Text style={styles.label}>Category *</Text>
              <TouchableOpacity
                style={styles.selectContainer}
                onPress={() => {
                  const next = (CATEGORIES.indexOf(formData.category) + 1) % CATEGORIES.length
                  setFormData({ ...formData, category: CATEGORIES[next] })
                }}
              >
                <Text style={styles.selectText}>{formData.category || "Select category..."}</Text>
              </TouchableOpacity>
            </View>

            <View style={[styles.formGroup, styles.halfWidth]}>
              <Text style={styles.label}>Type *</Text>
              <TouchableOpacity
                style={styles.selectContainer}
                onPress={() => {
                  const next = (SHOE_TYPES.indexOf(formData.type) + 1) % SHOE_TYPES.length
                  setFormData({ ...formData, type: SHOE_TYPES[next] })
                }}
              >
                <Text style={styles.selectText}>{formData.type || "Select type..."}</Text>
              </TouchableOpacity>
            </View>
          </View>

          {/* Stock and Sale */}
          <View style={styles.row}>
            <View style={[styles.formGroup, styles.halfWidth]}>
              <Text style={styles.label}>Stock</Text>
              <TextInput
                style={styles.input}
                placeholder="0"
                value={formData.stock}
                onChangeText={(text) => setFormData({ ...formData, stock: text })}
                keyboardType="number-pad"
              />
            </View>

            <View style={[styles.formGroup, styles.halfWidth]}>
              <Text style={styles.label}>Sale (%)</Text>
              <TextInput
                style={styles.input}
                placeholder="0"
                value={formData.sale}
                onChangeText={(text) => setFormData({ ...formData, sale: text })}
                keyboardType="decimal-pad"
              />
            </View>
          </View>

          {/* Price */}
          <View style={styles.formGroup}>
            <Text style={styles.label}>Retail Price (₱) *</Text>
            <TextInput
              style={styles.input}
              placeholder="0.00"
              value={formData.price}
              onChangeText={(text) => setFormData({ ...formData, price: text })}
              keyboardType="decimal-pad"
            />
          </View>

          {/* Wholesale Tiers */}
          <View style={styles.formGroup}>
            <Text style={styles.label}>Wholesale Tiers</Text>
            {tiers.map((tier, index) => (
              <View key={index} style={styles.tierRow}>
                <TextInput
                  style={[styles.input, styles.tierInput]}
                  placeholder="Min"
                  value={tier.min}
                  onChangeText={(text) => {
                    const updated = [...tiers]
                    updated[index].min = text
                    setTiers(updated)
                  }}
                  keyboardType="number-pad"
                />
                <TextInput
                  style={[styles.input, styles.tierInput]}
                  placeholder="Max"
                  value={tier.max}
                  onChangeText={(text) => {
                    const updated = [...tiers]
                    updated[index].max = text
                    setTiers(updated)
                  }}
                  keyboardType="number-pad"
                />
                <TextInput
                  style={[styles.input, styles.tierInput]}
                  placeholder="Discount %"
                  value={tier.discount}
                  onChangeText={(text) => {
                    const updated = [...tiers]
                    updated[index].discount = text
                    setTiers(updated)
                  }}
                  keyboardType="decimal-pad"
                />
                <TouchableOpacity onPress={() => removeTier(index)}>
                  <Ionicons name="trash-outline" size={20} color="red" />
                </TouchableOpacity>
              </View>
            ))}
            <TouchableOpacity onPress={addTier}>
              <Text style={styles.addTierText}>+ Add Tier</Text>
            </TouchableOpacity>
          </View>

          {/* Colors and Sizes */}
          <View style={styles.formGroup}>
            <Text style={styles.label}>Colors *</Text>
            <ColorPicker selectedColors={selectedColors} onColorChange={setSelectedColors} />
          </View>

          <View style={styles.formGroup}>
            <Text style={styles.label}>Sizes *</Text>
            <SizePicker selectedSizes={selectedSizes} onSizeChange={setSelectedSizes} />
          </View>

          {/* Image Picker (Moved to Last) */}
          <View style={styles.formGroup}>
            <Text style={styles.label}>Item Images *</Text>
            <TouchableOpacity style={styles.imagePicker} onPress={pickImages}>
              <Text style={{ color: "#999" }}>Tap to choose images</Text>
            </TouchableOpacity>

            {images.length > 0 && (
              <View style={styles.imageGrid}>
                {images.map((uri, index) => (
                  <View key={index} style={styles.imageWrapper}>
                    <Image source={{ uri }} style={styles.imagePreview} />
                    <TouchableOpacity
                      style={styles.removeImage}
                      onPress={() => removeImage(index)}
                    >
                      <Ionicons name="close-circle" size={20} color="red" />
                    </TouchableOpacity>
                  </View>
                ))}
              </View>
            )}
          </View>

          {/* Buttons */}
          <View style={styles.buttonContainer}>
            <TouchableOpacity style={[styles.button, styles.cancelButton]} onPress={onClose}>
              <Text style={styles.cancelButtonText}>Cancel</Text>
            </TouchableOpacity>
            <TouchableOpacity style={[styles.button, styles.submitButton]} onPress={handleAddItem}>
              <Text style={styles.submitButtonText}>Create Item</Text>
            </TouchableOpacity>
          </View>
        </ScrollView>
      </SafeAreaView>
    </Modal>
  )
}

const styles = StyleSheet.create({
  container: { flex: 1, backgroundColor: "#f5f5f5" },
  header: {
    flexDirection: "row",
    justifyContent: "space-between",
    padding: 16,
    backgroundColor: "#fff",
    borderBottomWidth: 1,
    borderColor: "#eee",
  },
  headerTitle: { fontSize: 20, fontWeight: "600" },
  form: { padding: 16 },
  formGroup: { marginBottom: 16 },
  label: { fontWeight: "600", marginBottom: 6 },
  input: {
    backgroundColor: "#fff",
    borderWidth: 1,
    borderColor: "#ddd",
    borderRadius: 8,
    paddingHorizontal: 12,
    paddingVertical: 8,
  },
  textArea: { minHeight: 80, textAlignVertical: "top" },
  row: { flexDirection: "row", justifyContent: "space-between", gap: 10 },
  halfWidth: { flex: 1 },
  selectContainer: {
    backgroundColor: "#fff",
    borderWidth: 1,
    borderColor: "#ddd",
    borderRadius: 8,
    padding: 12,
  },
  selectText: { color: "#333" },
  imagePicker: {
    backgroundColor: "#fff",
    borderWidth: 1,
    borderColor: "#ddd",
    borderRadius: 8,
    padding: 16,
    alignItems: "center",
  },
  imageGrid: {
    flexDirection: "row",
    flexWrap: "wrap",
    gap: 10,
    marginTop: 10,
  },
  imageWrapper: { position: "relative" },
  imagePreview: { width: 90, height: 90, borderRadius: 8 },
  removeImage: { position: "absolute", top: -6, right: -6 },
  tierRow: { flexDirection: "row", alignItems: "center", gap: 6, marginBottom: 8 },
  tierInput: { flex: 1 },
  addTierText: { color: "#D4A574", fontWeight: "600", marginTop: 8 },
  buttonContainer: { flexDirection: "row", gap: 10, marginTop: 20, marginBottom: 40 },
  button: { flex: 1, padding: 12, borderRadius: 8, alignItems: "center" },
  cancelButton: { backgroundColor: "#eee" },
  submitButton: { backgroundColor: "#D4A574" },
  submitButtonText: { color: "#fff", fontWeight: "600" },
  cancelButtonText: { color: "#333", fontWeight: "600" },
})
